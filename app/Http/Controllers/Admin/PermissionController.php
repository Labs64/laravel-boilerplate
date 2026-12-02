<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\ApiTokenController;
use App\Http\Controllers\Controller;
use App\Models\Auth\Role\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The permissions of each role (config/permissions.php), as a table of
 * checkboxes. The administrator role always has all of them.
 */
class PermissionController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.permissions', [
            'roles' => Role::orderBy('name')->get(),
            'permissions' => config('permissions.list'),
            'areas' => config('permissions.areas', []),
            'grantable' => ApiTokenController::grantable($request->user()),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['array'],
            'permissions.*.*' => ['string', Rule::in(array_keys(config('permissions.list')))],
        ]);

        // Nobody hands out a permission they lack, not even to their own role:
        // those keep what is stored, and the rest follows the ticked boxes.
        $grantable = ApiTokenController::grantable($request->user());

        // A role without a ticked box loses its permissions. The administrator
        // role is never changed here: the application relies on it.
        Role::query()->where('name', '!=', 'administrator')->get()->each(function (Role $role) use ($request, $grantable) {
            $ticked = array_intersect((array) $request->input("permissions.{$role->id}", []), $grantable);
            $kept = array_diff($role->permissions ?? [], $grantable);

            // The order of the list, without repeats.
            $role->forceFill(['permissions' => array_values(array_intersect(array_keys(config('permissions.list')), [...$ticked, ...$kept]))])->save();
        });

        $redirect = redirect()->route('admin.permissions')->withFlashSuccess(__('views.admin.permissions.saved'));

        // Every admin screen also needs "admin.access": without it, these permissions open nothing.
        $areas = (array) config('permissions.areas', []);
        $withoutAccess = Role::query()->where('name', '!=', 'administrator')->orderBy('name')->get()
            ->filter(fn (Role $role) => ! in_array('admin.access', $role->permissions ?? [], true)
                && array_diff($role->permissions ?? [], $areas) !== [])
            ->pluck('name');

        if ($withoutAccess->isNotEmpty()) {
            $redirect->withFlashWarning(__('views.admin.permissions.needs_admin_access', [
                'roles' => $withoutAccess->implode(', '),
                'permission' => __('permissions.admin.access'),
            ]));
        }

        return $redirect;
    }
}
