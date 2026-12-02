<?php

namespace App\Support;

use App\Models\Auth\Role\Role;
use App\Models\Auth\User\User;
use Throwable;

/**
 * The access decision for a user and a permission, with its reason: first the
 * roles (does one grant it?), then, for a permission listed under
 * "entitlements" in config/permissions.php, the licence (does NetLicensing
 * validate the product module?). Access needs both; a licence check that
 * cannot be answered refuses.
 *
 * Reasons: administrator, granted, entitled, no_role, needs_plan, unverified.
 */
class Access
{
    /**
     * @return array{permission: string, allowed: bool, roles: list<string>, module: ?string, reason: string}
     */
    public function decide(User $user, string $permission): array
    {
        $module = $this->module($permission);
        $decision = fn (bool $allowed, string $reason, array $roles = []) => [
            'permission' => $permission, 'allowed' => $allowed, 'roles' => $roles, 'module' => $module, 'reason' => $reason,
        ];

        if ($user->hasRole('administrator')) {
            return $decision(true, 'administrator', ['administrator']);
        }

        $roles = $user->roles
            ->filter(fn (Role $role) => in_array($permission, $role->permissions ?? [], true))
            ->pluck('name')->values()->all();

        if ($roles === []) {
            return $decision(false, 'no_role');
        }

        if ($module === null) {
            return $decision(true, 'granted', $roles);
        }

        try {
            $entitled = $user->hasAccess($module);
        } catch (Throwable $e) {
            report($e);

            return $decision(false, 'unverified', $roles);
        }

        return $decision($entitled, $entitled ? 'entitled' : 'needs_plan', $roles);
    }

    /**
     * Every permission, areas first.
     *
     * @return list<array{permission: string, allowed: bool, roles: list<string>, module: ?string, reason: string}>
     */
    public function all(User $user): array
    {
        $areas = (array) config('permissions.areas', []);
        $permissions = array_keys((array) config('permissions.list'));
        usort($permissions, fn (string $a, string $b) => in_array($b, $areas, true) <=> in_array($a, $areas, true));

        return array_map(fn (string $permission) => $this->decide($user, $permission), $permissions);
    }

    /** The NetLicensing product module that entitles the permission, if any. */
    public function module(string $permission): ?string
    {
        $key = (config('permissions.entitlements')[$permission] ?? null);

        return $key ? (config($key) ?: null) : null;
    }

    public function needsEntitlement(string $permission): bool
    {
        return (bool) (config('permissions.entitlements')[$permission] ?? null);
    }
}
