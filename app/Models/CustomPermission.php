<?php

namespace App\Models;

use App\Models\Auth\Role\Role;
use App\Models\Auth\User\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Database\SQLiteDatabaseDoesNotExistException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use PDOException;

/**
 * A permission an administrator added on the Permissions screen. It joins the
 * built-in ones of config/permissions.php at boot (see merge()), so roles tick
 * it and code asks for it like any other: can:reports.view, @can, hasPermission().
 *
 * @property int $id
 * @property string $key
 * @property string $label
 * @property string|null $group
 * @property string $level
 * @property bool $area
 * @property bool $sensitive
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class CustomPermission extends Model
{
    private const CACHE_KEY = 'custom-permissions';

    protected $fillable = ['key', 'label', 'group', 'level', 'area', 'sensitive'];

    protected function casts(): array
    {
        return ['area' => 'boolean', 'sensitive' => 'boolean'];
    }

    protected static function booted(): void
    {
        // Known at once, also to the rest of this request.
        static::saved(function () {
            Cache::forget(self::CACHE_KEY);
            self::merge();
        });

        // A deleted permission is taken from every role, so that nothing still grants it.
        static::deleted(function (CustomPermission $permission) {
            Cache::forget(self::CACHE_KEY);

            Role::query()->whereNotNull('permissions')->get()
                ->filter(fn (Role $role) => in_array($permission->key, $role->permissions ?? [], true))
                ->each(function (Role $role) use ($permission) {
                    $role->permissions = array_values(array_diff($role->permissions, [$permission->key]));
                    $role->save();
                });
        });
    }

    /**
     * Adds the stored permissions to the permissions configuration: the list,
     * their group and level, and whether they open an area or are sensitive.
     * Before the table exists (a new installation) there is nothing to add.
     */
    public static function merge(): void
    {
        try {
            $stored = Cache::rememberForever(self::CACHE_KEY, fn () => Schema::hasTable('custom_permissions')
                ? self::query()->orderBy('key')->get(['key', 'label', 'group', 'level', 'area', 'sensitive'])->toArray()
                : []);
        } catch (QueryException|PDOException|SQLiteDatabaseDoesNotExistException) {
            // No database yet (composer install, package:discover, a build step): nothing to merge.
            return;
        }

        if ($stored === []) {
            return;
        }

        // Keys hold dots, so each array is replaced whole rather than set by path.
        $list = (array) config('permissions.list', []);
        $groups = (array) config('permissions.groups', []);
        $areas = (array) config('permissions.areas', []);
        $sensitive = (array) config('permissions.sensitive', []);

        foreach ($stored as $permission) {
            if (array_key_exists($permission['key'], $list)) {
                continue;
            }

            $list[$permission['key']] = $permission['label'];
            $key = $permission['key'];
            Gate::define($key, fn (User $user) => $user->hasPermission($key));

            if ($permission['group'] && isset($groups[$permission['group']])) {
                $groups[$permission['group']]['permissions'][$permission['key']] = $permission['level'];
            }
            if ($permission['area']) {
                $areas[] = $permission['key'];
            }
            if ($permission['sensitive']) {
                $sensitive[] = $permission['key'];
            }
        }

        config([
            'permissions.list' => $list,
            'permissions.groups' => $groups,
            'permissions.areas' => $areas,
            'permissions.sensitive' => $sensitive,
        ]);
    }
}
