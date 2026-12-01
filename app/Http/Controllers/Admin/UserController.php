<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auth\Role\Role;
use App\Models\Auth\User\User;
use App\Notifications\Auth\InviteUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.users.index', [
            'users' => User::with('roles')->search($request->string('q'))->sortable(['email' => 'asc'])->paginate(),
        ]);
    }

    public function restore(Request $request): View
    {
        return view('admin.users.restore', [
            'users' => User::onlyTrashed()->with('roles')->search($request->string('q'))->sortable(['email' => 'asc'])->paginate(),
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
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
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

        $user->notify(new InviteUser);

        return redirect()->route('admin.users')->withFlashSuccess(__('views.admin.users.create.created', ['email' => $user->email]));
    }

    public function restoreUser(int $id): RedirectResponse
    {
        $user = User::withTrashed()->find($id);

        if (! $user) {
            return redirect()->route('admin.users')->withFlashDanger(__('exceptions.backend.access.users.restore_error'));
        }

        $user->restore();

        return redirect()->route('admin.users')->withFlashSuccess(__('views.admin.users.flash.restored'));
    }

    public function show(User $user): View
    {
        return view('admin.users.show', ['user' => $user]);
    }

    public function edit(Request $request, User $user): View
    {
        $this->onlyAdministratorsChangeAdministrators($request, $user);

        return view('admin.users.edit', [
            'user' => $user,
            // Only administrators hand out the administrator role.
            'roles' => Role::get()->reject(fn (Role $role) => $role->name === 'administrator' && ! $request->user()->hasRole('administrator')),
        ]);
    }

    /**
     * Whoever manages users but is no administrator could otherwise take over
     * an administrator, by changing their password, or hand the role to themselves.
     */
    private function onlyAdministratorsChangeAdministrators(Request $request, ?User $user): void
    {
        abort_if($user?->hasRole('administrator') && ! $request->user()->hasRole('administrator'), 403);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->onlyAdministratorsChangeAdministrators($request, $user);

        $validator = Validator::make($request->all(), [
            'name' => 'required|max:255',
            'email' => 'required|email|max:255',
            'active' => 'sometimes|boolean',
            'confirmed' => 'sometimes|boolean',
            'roles' => 'sometimes|array',
            'roles.*' => 'nullable|exists:roles,id',
        ]);

        $validator->sometimes('email', 'unique:users', fn ($input) => strtolower((string) $input->email) !== strtolower($user->email));
        $validator->sometimes('password', [Password::defaults(), 'confirmed'], fn ($input) => filled($input->password));

        if ($validator->fails()) {
            return redirect()->back()->withInput()->withErrors($validator);
        }

        $user->name = $request->input('name');
        $user->email = $request->input('email');

        if ($request->filled('password')) {
            $user->password = bcrypt($request->input('password'));
        }

        // The form has no status checkboxes for administrators, so their status is left alone.
        if (! $user->hasRole('administrator')) {
            $user->active = $request->boolean('active');
            $user->confirmed = $request->boolean('confirmed');
        }

        $user->save();

        // Keeps this session when administrators change their own password:
        // AuthenticateSession stores the hash of the signed-in user.
        if ($user->is($request->user())) {
            Auth::setUser($user);
        }

        if ($request->has('roles')) {
            $roles = array_map('intval', array_filter($request->input('roles', [])));

            if (! $request->user()->hasRole('administrator')) {
                $roles = array_diff($roles, [(int) Role::whereName('administrator')->value('id')]);
            }

            $user->roles()->sync($roles);
        }

        return redirect()->intended(route('admin.users'));
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $this->onlyAdministratorsChangeAdministrators($request, User::find($id));

        if (Auth::id() === $id) {
            return redirect()->route('admin.users')->withFlashDanger(__('exceptions.backend.access.users.cant_delete_self'));
        }

        if (! User::find($id)?->delete()) {
            return redirect()->route('admin.users')->withFlashDanger(__('exceptions.backend.access.users.delete_error'));
        }

        return redirect()->route('admin.users')->withFlashSuccess(__('views.admin.users.flash.deleted'));
    }
}
