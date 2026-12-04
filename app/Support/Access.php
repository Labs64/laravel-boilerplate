<?php

namespace App\Support;

use App\Models\Auth\Role\Role;
use App\Models\Auth\User\User;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;
use Throwable;

/**
 * The access decision for a user and a permission, with its reason: first the
 * roles (does one grant it?), then, for a permission listed under
 * "entitlements" in config/permissions.php, the licence (does NetLicensing
 * validate the product module, or, for a Pricing Table module, does the plan
 * include the feature?). Access needs both; a licence check that cannot be
 * answered refuses.
 *
 * Reasons: administrator, granted, entitled, no_role, needs_plan, unverified.
 */
class Access
{
    /**
     * @return array{permission: string, allowed: bool, roles: list<string>, module: ?string, feature: ?string, reason: string}
     */
    public function decide(User $user, string $permission): array
    {
        $module = $this->module($permission);
        $feature = $this->feature($permission);
        $decision = fn (bool $allowed, string $reason, array $roles = []) => [
            'permission' => $permission, 'allowed' => $allowed, 'roles' => $roles, 'module' => $module, 'feature' => $feature, 'reason' => $reason,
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

        if (! $this->needsEntitlement($permission)) {
            return $decision(true, 'granted', $roles);
        }

        // A feature of a module that is not configured can never be validated; only
        // the roles that skip licensing pass, as they do in User::hasAccess().
        if ($module === null && $feature !== null) {
            $exempt = $user->hasRoles((array) config('protection.except_roles'));

            return $decision($exempt, $exempt ? 'entitled' : 'needs_plan', $roles);
        }

        if ($module === null) {
            return $decision(true, 'granted', $roles);
        }

        try {
            $entitled = $user->hasAccess($module, $feature);
        } catch (Throwable $e) {
            report($e);

            return $decision(false, 'unverified', $roles);
        }

        return $decision($entitled, $entitled ? 'entitled' : 'needs_plan', $roles);
    }

    /**
     * Every permission, areas first.
     *
     * @return list<array{permission: string, allowed: bool, roles: list<string>, module: ?string, feature: ?string, reason: string}>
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
        $entitlement = $this->entitlement($permission);
        $key = is_array($entitlement) ? ($entitlement[0] ?? null) : $entitlement;

        return $key ? (config($key) ?: null) : null;
    }

    /** The feature of a Pricing Table plan that entitles the permission, if one is named. */
    public function feature(string $permission): ?string
    {
        $entitlement = $this->entitlement($permission);

        return is_array($entitlement) && filled($entitlement[1] ?? null) ? (string) $entitlement[1] : null;
    }

    /**
     * The entitlement as config/permissions.php lists it: the config key of a module
     * number, or that key and a feature number.
     *
     * @return string|array<int, string>|null
     */
    private function entitlement(string $permission): string|array|null
    {
        // Keys hold dots, so the entitlements are looked up in the array itself.
        return ((array) config('permissions.entitlements', []))[$permission] ?? null;
    }

    public function needsEntitlement(string $permission): bool
    {
        return (bool) (config('permissions.entitlements')[$permission] ?? null);
    }

    /**
     * How a feature is named on screen: the text under "features.<NUMBER>" in lang
     * when there is one, otherwise its NetLicensing number made readable
     * (REPORTS → Reports, API_CALLS → Api calls).
     */
    public static function featureLabel(string $feature): string
    {
        $key = 'features.'.$feature;

        return Lang::has($key) ? __($key) : Str::ucfirst(Str::lower(str_replace(['_', '-'], ' ', $feature)));
    }
}
