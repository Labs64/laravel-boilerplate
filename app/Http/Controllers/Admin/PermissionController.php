<?php

namespace App\Http\Controllers\Admin;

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
    public function index(): View
    {
        return view('admin.permissions', [
            'roles' => Role::orderBy('name')->get(),
            'permissions' => config('permissions.list'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['array'],
            'permissions.*.*' => ['string', Rule::in(array_keys(config('permissions.list')))],
        ]);

        // A role without a ticked box loses its permissions. The administrator
        // role is never changed here: the application relies on it.
        Role::query()->where('name', '!=', 'administrator')->get()->each(function (Role $role) use ($request) {
            $ticked = (array) $request->input("permissions.{$role->id}", []);

            // The order of the list, without repeats.
            $role->forceFill(['permissions' => array_values(array_intersect(array_keys(config('permissions.list')), $ticked))])->save();
        });

        return redirect()->route('admin.permissions')->withFlashSuccess(__('views.admin.permissions.saved'));
    }
}
