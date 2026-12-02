<?php

namespace App\Support;

/**
 * The permissions of config/permissions.php as the screens show them: in
 * groups, each permission with its level, and flagged where it is sensitive,
 * opens an area or also needs a plan.
 *
 * @phpstan-type Permission array{key: string, label: string, level: string, area: bool, sensitive: bool, needs_plan: bool}
 * @phpstan-type Group array{key: string, label: string, levels: list<string>, permissions: list<Permission>, sensitive: bool, needs_plan: bool}
 */
class Permissions
{
    /** From the least to the most a permission allows. */
    public const LEVELS = ['view', 'edit', 'manage'];

    /** @return array<string, string> the permission and the key of its label */
    public function list(): array
    {
        return (array) config('permissions.list', []);
    }

    public function exists(string $permission): bool
    {
        return array_key_exists($permission, $this->list());
    }

    public function label(string $permission): string
    {
        return __($this->list()[$permission] ?? $permission);
    }

    public function isSensitive(string $permission): bool
    {
        return in_array($permission, (array) config('permissions.sensitive', []), true);
    }

    public function isArea(string $permission): bool
    {
        return in_array($permission, (array) config('permissions.areas', []), true);
    }

    public function needsPlan(string $permission): bool
    {
        // Keys hold dots, so the entitlements are looked up in the array itself.
        return (bool) (((array) config('permissions.entitlements', []))[$permission] ?? false);
    }

    /** @return list<Group> */
    public function groups(): array
    {
        $list = $this->list();
        $groups = [];
        $placed = [];

        foreach ((array) config('permissions.groups', []) as $key => $group) {
            $levels = array_intersect_key((array) ($group['permissions'] ?? []), $list);
            $placed += $levels;
            $groups[] = $this->group((string) $key, $levels);
        }

        // A permission added to the list but to no group is still shown.
        $other = array_fill_keys(array_keys(array_diff_key($list, $placed)), 'manage');

        if ($other !== []) {
            $groups[] = $this->group('other', $other);
        }

        return array_values(array_filter($groups, fn (array $group) => $group['permissions'] !== []));
    }

    /** @return Group|null */
    public function find(string $key): ?array
    {
        return collect($this->groups())->firstWhere('key', $key);
    }

    /**
     * What a set of permissions grants, group by group: the level when it is
     * exactly one, otherwise how many of the group's permissions.
     *
     * @param  list<string>  $granted
     * @return list<array{key: string, label: string, level: ?string, granted: int, total: int}>
     */
    public function summarize(array $granted): array
    {
        $summary = [];

        foreach ($this->groups() as $group) {
            $keys = array_column($group['permissions'], 'key');
            $held = array_values(array_intersect($keys, $granted));

            if ($held === []) {
                continue;
            }

            $summary[] = [
                'key' => $group['key'],
                'label' => $group['label'],
                'level' => $this->levelOf($group, $held),
                'granted' => count($held),
                'total' => count($keys),
            ];
        }

        return $summary;
    }

    /**
     * The level whose permissions are exactly the ones held, if there is one.
     *
     * @param  Group  $group
     * @param  list<string>  $held
     */
    public function levelOf(array $group, array $held): ?string
    {
        foreach ($group['levels'] as $level) {
            $upTo = array_column(array_filter($group['permissions'], fn (array $permission) => $this->rank($permission['level']) <= $this->rank($level)), 'key');

            if (count($upTo) === count($held) && array_diff($upTo, $held) === []) {
                return $level;
            }
        }

        return null;
    }

    private function rank(string $level): int
    {
        $rank = array_search($level, self::LEVELS, true);

        return $rank === false ? count(self::LEVELS) : $rank;
    }

    /**
     * @param  array<string, string>  $levels  the permission and its level
     * @return Group
     */
    private function group(string $key, array $levels): array
    {
        $permissions = [];

        foreach ($levels as $permission => $level) {
            $permissions[] = [
                'key' => $permission,
                'label' => $this->label($permission),
                'level' => in_array($level, self::LEVELS, true) ? $level : 'manage',
                'area' => $this->isArea($permission),
                'sensitive' => $this->isSensitive($permission),
                'needs_plan' => $this->needsPlan($permission),
            ];
        }

        usort($permissions, fn (array $a, array $b) => $this->rank($a['level']) <=> $this->rank($b['level']));

        $present = array_unique(array_column($permissions, 'level'));

        return [
            'key' => $key,
            'label' => __("permissions.groups.{$key}"),
            'levels' => array_values(array_filter(self::LEVELS, fn (string $level) => in_array($level, $present, true))),
            'permissions' => $permissions,
            'sensitive' => in_array(true, array_column($permissions, 'sensitive'), true),
            'needs_plan' => in_array(true, array_column($permissions, 'needs_plan'), true),
        ];
    }
}
