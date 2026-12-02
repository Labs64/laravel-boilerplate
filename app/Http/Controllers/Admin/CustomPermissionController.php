<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomPermission;
use App\Support\Audit;
use App\Support\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Permissions that administrators add themselves. A role can be given one at
 * once; it guards something as soon as code asks for its key (can:, @can,
 * hasPermission()). The built-in ones of config/permissions.php stay as they are.
 */
class CustomPermissionController extends Controller
{
    public function index(Permissions $permissions): View
    {
        return view('admin.permissions.custom', [
            'custom' => CustomPermission::query()->orderBy('key')->get(),
            'groups' => collect((array) config('permissions.groups'))->keys()
                ->mapWithKeys(fn (string $key) => [$key => __("permissions.groups.{$key}")]),
            'levels' => Permissions::LEVELS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            // Like the built-in ones: lower-case words joined by dots, for example reports.view.
            'key' => ['required', 'string', 'max:100', 'regex:/^[a-z][a-z0-9_-]*(\.[a-z][a-z0-9_-]*)+$/',
                Rule::notIn(array_keys((array) config('permissions.list'))), Rule::unique('custom_permissions', 'key')],
            'label' => ['required', 'string', 'max:255'],
            'group' => ['nullable', 'string', Rule::in(array_keys((array) config('permissions.groups')))],
            'level' => ['required', Rule::in(Permissions::LEVELS)],
            'area' => ['boolean'],
            'sensitive' => ['boolean'],
        ]);

        $permission = CustomPermission::create($data + ['area' => false, 'sensitive' => false]);
        Audit::log('access.permission_created', $permission, ['subject_label' => $permission->key]);

        return redirect()->route('admin.permissions.custom')
            ->withFlashSuccess(__('views.admin.permissions.custom.created', ['key' => $permission->key]));
    }

    public function destroy(CustomPermission $customPermission): RedirectResponse
    {
        $customPermission->delete();
        Audit::log('access.permission_deleted', null, ['subject_label' => $customPermission->key]);

        return redirect()->route('admin.permissions.custom')
            ->withFlashSuccess(__('views.admin.permissions.custom.deleted', ['key' => $customPermission->key]));
    }
}
