<?php

namespace App\Support;

use App\Http\Controllers\ApiTokenController;
use App\Models\Auth\Role\Role;
use App\Models\Auth\User\User;

/**
 * Who may hand out which role to whom. Nobody gives a role that grants more
 * than they have themselves, only administrators touch administrators, and
 * only administrators change their own roles.
 */
class RoleAssignment
{
    /** Whether the actor may give the role to somebody, or take it away. */
    public static function mayHandOut(User $actor, Role $role): bool
    {
        return $actor->hasRole('administrator')
            || ($role->name !== 'administrator'
                && collect($role->permissions ?? [])->every(fn (string $permission) => $actor->hasPermission($permission)));
    }

    /** Whether the actor may change the user at all. */
    public static function mayChange(User $actor, User $target): bool
    {
        if ($actor->hasRole('administrator')) {
            return true;
        }

        if ($target->hasRole('administrator')) {
            return false;
        }

        return collect(array_keys((array) config('permissions.list')))
            ->every(fn (string $permission) => ! $target->hasPermission($permission) || $actor->hasPermission($permission));
    }

    /** Whether the actor may give the role to the user, or take it from them. */
    public static function mayAssign(User $actor, Role $role, User $target): bool
    {
        return self::mayHandOut($actor, $role)
            && self::mayChange($actor, $target)
            && ($actor->hasRole('administrator') || ! $actor->is($target));
    }

    /**
     * The permissions the actor may tick for a role.
     *
     * @return list<string>
     */
    public static function grantable(User $actor): array
    {
        return ApiTokenController::grantable($actor);
    }
}
