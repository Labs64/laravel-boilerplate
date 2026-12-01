<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\GeneralException;
use App\Http\Controllers\Controller;
use App\Models\Auth\Role\Role;
use App\Models\Auth\User\User;
use App\Repositories\Access\User\EloquentUserRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(protected EloquentUserRepository $repository) {}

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

    public function restoreUser(int $id): RedirectResponse
    {
        try {
            $this->repository->restore($id);
        } catch (GeneralException $e) {
            return redirect()->route('admin.users')->withFlashDanger($e->getMessage());
        }

        return redirect()->route('admin.users')->withFlashSuccess(__('views.admin.users.flash.restored'));
    }

    public function show(User $user): View
    {
        return view('admin.users.show', ['user' => $user]);
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', ['user' => $user, 'roles' => Role::get()]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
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

        if ($request->has('roles')) {
            $user->roles()->sync(array_filter($request->input('roles', [])));
        }

        return redirect()->intended(route('admin.users'));
    }

    public function destroy(int $id): RedirectResponse
    {
        try {
            $this->repository->destroy($id);
        } catch (GeneralException $e) {
            return redirect()->route('admin.users')->withFlashDanger($e->getMessage());
        }

        return redirect()->route('admin.users')->withFlashSuccess(__('views.admin.users.flash.deleted'));
    }
}
