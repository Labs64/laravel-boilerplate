<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auth\Role\Role;
use App\Models\Auth\User\User;
use App\Notifications\Auth\InviteUser;
use App\Rules\UniqueEmail;
use App\Support\Access;
use App\Support\Audit;
use App\Support\RoleAssignment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * The users, or with ?deleted=1 the deleted ones, which can be restored.
     */
    public function index(Request $request): View
    {
        $showingDeleted = $request->boolean('deleted');
        $query = $showingDeleted ? User::onlyTrashed() : User::query();

        return view('admin.users.index', [
            'users' => $query->with('roles')->search($request->string('q'))->sortable(['email' => 'asc'])->paginate(),
            'showingDeleted' => $showingDeleted,
            'deletedCount' => User::onlyTrashed()->count(),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create');
    }

    /**
     * Create an account and invite it to choose its own password.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', new UniqueEmail],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => bcrypt(Str::random(40)),
            'confirmation_code' => (string) Str::uuid(),
            'confirmed' => true,
            'active' => true,
        ]);

        if (config('auth.users.default_role')) {
            $user->roles()->attach(Role::firstOrCreate(['name' => config('auth.users.default_role')]));
        }

        $this->invite($user);

        return redirect()->route('admin.users')->withFlashSuccess(__('views.admin.users.create.created', ['email' => $user->email]));
    }

    /**
     * Send the invitation again, for one that was lost or written to the mail
     * log.
     */
    public function resendInvite(Request $request, User $user): RedirectResponse
    {
        $this->mayChange($request, $user);

        $this->invite($user);

        return redirect()->route('admin.users.show', $user)
            ->withFlashSuccess(__('views.admin.users.invite.sent', ['email' => $user->email]));
    }

    /**
     * Mail the link that lets the user choose a password. When the mailer keeps
     * mail on disk (log, array), the same link is put in the session so the
     * administrator can pass it on.
     */
    private function invite(User $user): void
    {
        $token = in_array(config('mail.default'), ['log', 'array'], true) ? PasswordBroker::createToken($user) : null;

        $user->notify(new InviteUser($token));

        Audit::log('users.invited', $user);

        if ($token) {
            session()->flash('invite_link', route('password.reset', ['token' => $token, 'email' => $user->email]));
            session()->flash('invite_mailer', config('mail.default'));
        }
    }

    public function restoreUser(Request $request, int $id): RedirectResponse
    {
        $user = User::withTrashed()->find($id);

        if (! $user) {
            return redirect()->route('admin.users')->withFlashDanger(__('exceptions.backend.access.users.restore_error'));
        }

        $this->mayChange($request, $user);

        $user->restore();

        Audit::log('users.restored', $user);

        return redirect()->route('admin.users')->withFlashSuccess(__('views.admin.users.flash.restored'));
    }

    public function show(Request $request, User $user, Access $access): View
    {
        return view('admin.users.show', [
            'user' => $user,
            'access' => $access->all($user),
            'canChange' => RoleAssignment::mayChange($request->user(), $user),
        ]);
    }

    public function edit(Request $request, User $user): View
    {
        $this->mayChange($request, $user);

        return view('admin.users.edit', [
            'user' => $user,
            'roles' => Role::get()->filter(fn (Role $role) => RoleAssignment::mayHandOut($request->user(), $role)),
        ]);
    }

    /**
     * Whoever manages users but is no administrator could otherwise take over a
     * stronger account (by changing its password) or hand a stronger role to
     * themselves or a friend. Nobody changes or deletes an account that holds
     * a permission they lack, and only administrators touch administrators.
     */
    private function mayChange(Request $request, ?User $target): void
    {
        abort_if($target !== null && ! RoleAssignment::mayChange($request->user(), $target), 403);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->mayChange($request, $user);

        $validator = Validator::make($request->all(), [
            'name' => 'required|max:255',
            'email' => ['required', 'email', 'max:255', new UniqueEmail($user->id)],
            'active' => 'sometimes|boolean',
            'confirmed' => 'sometimes|boolean',
            'roles' => 'sometimes|array',
            'roles.*' => 'nullable|exists:roles,id',
        ]);

        $validator->sometimes('password', [Password::defaults(), 'confirmed'], fn ($input) => filled($input->password));

        if ($validator->fails()) {
            return redirect()->back()->withInput()->withErrors($validator);
        }

        $user->name = $request->input('name');
        // Only the case differs: the stored address stays, it may be a licensee number.
        if (! $user->hasEmail($request->input('email'))) {
            $user->email = $request->input('email');
        }

        if ($request->filled('password')) {
            $user->password = bcrypt($request->input('password'));
        }

        // The form has no status checkboxes for administrators, so their status is left alone.
        if (! $user->hasRole('administrator')) {
            $user->active = $request->boolean('active');
            $user->confirmed = $request->boolean('confirmed');
        }

        // The status is a flag: 1 and true are the same.
        $changes = collect($user->getDirty())->only(['name', 'email', 'active', 'confirmed'])
            ->reject(fn ($new, $attribute) => in_array($attribute, ['active', 'confirmed'], true) && (bool) $user->getOriginal($attribute) === (bool) $new)
            ->map(fn ($new, $attribute) => ['old' => $user->getOriginal($attribute), 'new' => $new])
            ->all();

        $user->save();

        // Keeps this session when administrators change their own password:
        // AuthenticateSession stores the hash of the signed-in user.
        if ($user->is($request->user())) {
            Auth::setUser($user);
        }

        // Nobody but an administrator changes their own roles or hands out one they could not have.
        if ($request->has('roles') && ($request->user()->hasRole('administrator') || ! $user->is($request->user()))) {
            $actor = $request->user();
            $requested = Role::whereIn('id', array_filter($request->input('roles', [])))->get()
                ->filter(fn (Role $role) => RoleAssignment::mayHandOut($actor, $role));

            $synced = $user->roles()->sync($requested->modelKeys());
        }

        $roleNames = fn (array $ids) => Role::whereIn('id', $ids)->pluck('name')->all();

        $logged = array_filter([
            'changes' => $changes,
            // The password itself is never logged.
            'password_changed' => $request->filled('password'),
            'roles_added' => $roleNames($synced['attached'] ?? []),
            'roles_removed' => $roleNames($synced['detached'] ?? []),
        ]);

        if ($logged) {
            Audit::log('users.updated', $user, $logged);
        }

        return redirect()->intended(route('admin.users'));
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $this->mayChange($request, User::find($id));

        if (Auth::id() === $id) {
            return redirect()->route('admin.users')->withFlashDanger(__('exceptions.backend.access.users.cant_delete_self'));
        }

        $target = User::find($id);

        if (! $target?->delete()) {
            return redirect()->route('admin.users')->withFlashDanger(__('exceptions.backend.access.users.delete_error'));
        }

        Audit::log('users.deleted', $target);

        return redirect()->route('admin.users')->withFlashSuccess(__('views.admin.users.flash.deleted'));
    }
}
