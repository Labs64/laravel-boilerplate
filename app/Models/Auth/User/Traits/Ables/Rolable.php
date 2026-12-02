<?php

namespace App\Models\Auth\User\Traits\Ables;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

trait Rolable
{
    /** Whether the user has the role: a model, an id or a name. */
    public function hasRole(Model|int|string $role): bool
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
     * How many of the roles the user has, or with $all whether they have every one.
     *
     * @param  Model|Collection<array-key, mixed>|array<int, int|string>|int|string|null  $roles
     */
    public function hasRoles(Model|Collection|array|int|string|null $roles, bool $all = false): bool|int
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
            // An empty setting names no role, which nobody has.
            if ($role !== null && $this->hasRole($role)) {
                $hasRoles++;
            }
        }

        return ($all) ? ($hasRoles == count($roles)) : ($hasRoles);
    }
}
