<?php

namespace App\Http\Controllers\Admin;

use App\Models\Auth\Role\Role;
use Closure;
use ColorlibHQ\Gentelella\Crud\ResourceController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;

/**
 * Roles, built on the CRUD engine: this class is the whole screen. Generate
 * your own with "php artisan gentelella:crud Product".
 */
class RoleController extends ResourceController
{
    public function __construct()
    {
        parent::__construct();

        $this->middleware('can:roles.manage');
    }

    protected function setup(): void
    {
        $this->panel
            ->model(Role::class)
            ->route('admin/roles')
            ->entity(__('views.admin.roles.singular'), __('views.admin.roles.plural'))
            ->query(fn ($query) => $query->withCount('users'))
            ->columns([
                ['name' => 'name', 'label' => __('views.admin.roles.name'), 'searchable' => true, 'strong' => true],
                ['name' => 'users_count', 'label' => __('views.admin.roles.users'), 'orderable' => false],
            ])
            ->fields([
                [
                    'name' => 'name',
                    'label' => __('views.admin.roles.name'),
                    'rules' => fn (?Role $role) => array_filter([
                        'required',
                        'string',
                        'max:191',
                        Rule::unique('roles', 'name')->ignore($role?->getKey()),
                        // The application looks these up by name.
                        $role?->isProtected() ? function (string $attribute, mixed $value, Closure $fail) use ($role) {
                            if ($value !== $role->name) {
                                $fail(__('views.admin.roles.protected_rename'));
                            }
                        } : null,
                    ]),
                ],
            ]);
    }

    public function destroy(int|string $id): RedirectResponse
    {
        /** @var Role $role */
        $role = $this->panel->findOrFail($id);

        if ($role->isProtected()) {
            return redirect()->route('admin.roles.index')->withFlashDanger(__('views.admin.roles.protected'));
        }

        $role->delete();

        return redirect()
            ->route('admin.roles.index')
            ->with('status', __(':entity deleted.', ['entity' => ucfirst($this->panel->getSingular())]));
    }
}
