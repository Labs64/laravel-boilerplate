<?php

namespace App\Observers;

use App\Models\Auth\Role\Role;
use App\Support\Audit;

/** Roles are logged wherever they are changed: the CRUD screen, the permissions matrix, code. */
class RoleObserver
{
    public function created(Role $role): void
    {
        Audit::log('roles.created', $role);
    }

    public function updated(Role $role): void
    {
        $changes = [];

        foreach (['name', 'permissions'] as $attribute) {
            if ($role->wasChanged($attribute)) {
                $changes[$attribute] = ['old' => $role->getOriginal($attribute), 'new' => $role->getAttribute($attribute)];
            }
        }

        if ($changes) {
            Audit::log('roles.updated', $role, ['changes' => $changes]);
        }
    }

    public function deleted(Role $role): void
    {
        Audit::log('roles.deleted', $role);
    }
}
