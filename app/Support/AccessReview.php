<?php

namespace App\Support;

use App\Models\Auth\Role\Role;
use App\Models\Auth\User\User;
use App\Models\Protection\ProtectionValidation;
use Illuminate\Database\Eloquent\Collection;
use Spatie\Activitylog\Models\Activity;

/**
 * What an administrator checks from time to time once there are many roles:
 * roles nobody uses or that grant nothing, roles that are nearly the same,
 * who holds sensitive permissions, permissions nobody is given, and what
 * changed since the last review. Also answers "who can do X?".
 */
class AccessReview
{
    /** @var array<string, \Illuminate\Support\Collection<int, int>> */
    private array $validUsers = [];

    /** @var Collection<int, Role>|null */
    private ?Collection $roles = null;

    public function __construct(private Permissions $permissions) {}

    /** @return Collection<int, Role> every role with its number of people */
    public function roles(): Collection
    {
        return $this->roles ??= Role::query()->withCount('users')->orderBy('name')->get();
    }

    /** @return Collection<int, Role> the roles other than the administrator that grant it */
    public function rolesGranting(string $permission): Collection
    {
        return $this->roles()
            ->filter(fn (Role $role) => $role->name !== 'administrator' && in_array($permission, $role->permissions ?? [], true))
            ->values();
    }

    /** @return array<string, int> how many roles grant each permission */
    public function grantCounts(): array
    {
        return collect($this->permissions->list())
            ->map(fn (string $label, string $permission) => $this->rolesGranting($permission)->count())
            ->all();
    }

    /**
     * The people a permission reaches through their roles (administrators apart).
     *
     * @param  list<int>  $roleIds
     * @return array{people: Collection<int, User>, count: int}
     */
    public function peopleWith(array $roleIds, int $limit = 50): array
    {
        $query = User::query()
            ->whereHas('roles', fn ($query) => $query->whereIn('roles.id', $roleIds))
            ->whereDoesntHave('roles', fn ($query) => $query->where('name', 'administrator'));

        return [
            'people' => (clone $query)->with('roles')->orderBy('name')->limit($limit)->get(),
            'count' => $query->count(),
        ];
    }

    public function administratorCount(): int
    {
        return User::query()->whereHas('roles', fn ($query) => $query->where('name', 'administrator'))->count();
    }

    /**
     * Of the people a permission reaches, how many have a valid plan, as
     * NetLicensing last confirmed it. Only stored answers are read: listing
     * people never calls NetLicensing.
     *
     * @param  list<int>  $roleIds
     */
    public function validPlans(array $roleIds, string $module): int
    {
        $userIds = User::query()
            ->whereHas('roles', fn ($query) => $query->whereIn('roles.id', $roleIds))
            ->whereDoesntHave('roles', fn ($query) => $query->where('name', 'administrator'))
            ->pluck('id');

        // Read once per module, however many permissions the review asks about.
        $this->validUsers[$module] ??= ProtectionValidation::validUserIds($module);

        return $userIds->intersect($this->validUsers[$module])->count();
    }

    /** @return Collection<int, Role> roles nobody has, which can go */
    public function unused(): Collection
    {
        return $this->roles()->filter(fn (Role $role) => ! $role->isProtected() && $role->users_count === 0)->values();
    }

    /** @return Collection<int, Role> roles that grant nothing */
    public function empty(): Collection
    {
        return $this->roles()->filter(fn (Role $role) => $role->name !== 'administrator' && ($role->permissions ?? []) === [])->values();
    }

    /**
     * Roles that are nearly the same, candidates to merge: groups of roles with
     * the very same permissions, then pairs that differ by one permission.
     *
     * @return list<array{roles: list<Role>, only: list<string>}>
     */
    public function alike(): array
    {
        $roles = $this->roles()->filter(fn (Role $role) => $role->name !== 'administrator' && count($role->permissions ?? []) >= 2)->values();
        $key = function (Role $role): string {
            $permissions = $role->permissions ?? [];
            sort($permissions);

            return implode(',', $permissions);
        };

        $found = $roles->groupBy($key)
            ->filter(fn ($same) => $same->count() > 1)
            ->map(fn ($same) => ['roles' => $same->values()->all(), 'only' => []])
            ->values()
            ->all();

        // One role per group of identical ones is enough to compare with the others.
        $distinct = $roles->unique($key)->values();

        foreach ($distinct as $i => $first) {
            foreach ($distinct->slice($i + 1) as $second) {
                $a = $first->permissions ?? [];
                $b = $second->permissions ?? [];
                $difference = [...array_diff($a, $b), ...array_diff($b, $a)];

                if (count($difference) === 1) {
                    $found[] = ['roles' => [$first, $second], 'only' => $difference];
                }
            }
        }

        return $found;
    }

    /**
     * People (administrators apart) who hold a sensitive permission, with the
     * permissions and the roles that give them.
     *
     * @return list<array{user: User, permissions: list<string>, roles: list<string>}>
     */
    public function sensitiveHolders(int $limit = 100): array
    {
        $sensitive = (array) config('permissions.sensitive', []);
        $roles = $this->roles()->filter(fn (Role $role) => $role->name !== 'administrator' && array_intersect($sensitive, $role->permissions ?? []) !== []);

        if ($roles->isEmpty()) {
            return [];
        }

        return $this->peopleWith($roles->modelKeys(), $limit)['people']
            ->map(function (User $user) use ($sensitive) {
                $giving = $user->roles->filter(fn (Role $role) => array_intersect($sensitive, $role->permissions ?? []) !== []);

                return [
                    'user' => $user,
                    'permissions' => array_values(array_unique(array_merge(...$giving->map(fn (Role $role) => array_values(array_intersect($sensitive, $role->permissions ?? [])))->all()))),
                    'roles' => $giving->pluck('name')->values()->all(),
                ];
            })
            ->values()
            ->all();
    }

    /** @return list<string> permissions no role grants (only administrators have them) */
    public function ungranted(): array
    {
        return array_keys(array_filter($this->grantCounts(), fn (int $count) => $count === 0));
    }

    public function lastReview(): ?Activity
    {
        return Activity::query()->where('event', 'access.reviewed')->latest('id')->first();
    }

    /**
     * Changes to roles and to who has them since the last review.
     *
     * @return Collection<int, Activity>
     */
    public function changes(int $limit = 50): Collection
    {
        $since = $this->lastReview()?->getKey() ?? 0;

        return Activity::query()
            ->with('causer')
            ->where('id', '>', $since)
            ->whereIn('event', ['roles.created', 'roles.updated', 'roles.deleted', 'users.updated'])
            ->latest('id')
            ->limit($limit * 4)
            ->get()
            ->filter(fn (Activity $activity) => $activity->event !== 'users.updated'
                || data_get($activity->properties, 'roles_added') || data_get($activity->properties, 'roles_removed'))
            ->take($limit)
            ->values();
    }
}
