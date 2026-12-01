<?php

namespace App\Models\Auth\User\Traits\Ables;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

trait Rolable
{
    /**
     * Checks if the user has a role.
     *
     * @return bool
     */
    public function hasRole($role)
    {
        if ($role instanceof Model) {
            $role = $role->getKey();
        }

        if ($this->roles->isEmpty()) {
            return false;
        }

        return $this->roles->contains(fn (Model $assigned) => (string) $assigned->getKey() === (string) $role || $assigned->name === $role);
    }

    /**
     * Checks if the user has a roles.
     *
     * @param  bool  $all
     * @return bool|int
     */
    public function hasRoles($roles, $all = false)
    {
        if ($roles instanceof Model) {
            $roles = $roles->getKey();
        }

        if ($roles instanceof Collection) {
            $roles = $roles instanceof EloquentCollection ? $roles->modelKeys() : $roles->all();
        }

        $roles = ! is_array($roles) ? [$roles] : $roles;

        $hasRoles = 0;

        foreach ($roles as $role) {
            if ($this->hasRole($role)) {
                $hasRoles++;
            }
        }

        return ($all) ? ($hasRoles == count($roles)) : ($hasRoles);
    }
}
