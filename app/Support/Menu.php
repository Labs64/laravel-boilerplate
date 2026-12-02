<?php

namespace App\Support;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

/**
 * Turns config/menu.php into what the current user can see.
 */
class Menu
{
    /**
     * @return list<array{key: ?string, label: string, items: list<array{label: string, href: string, icon: string, title: ?string, description: ?string, external: bool, can: ?string, active: bool}>}>
     */
    public function groups(): array
    {
        $groups = [];

        foreach ((array) config('menu') as $group) {
            if (isset($group['can']) && ! Gate::allows($group['can'])) {
                continue;
            }

            $items = [];

            foreach ($group['items'] as $item) {
                if ($resolved = $this->resolve($item)) {
                    $items[] = $resolved;
                }
            }

            if ($items) {
                $groups[] = ['key' => $group['key'] ?? null, 'label' => __($group['label']), 'items' => $items];
            }
        }

        return $groups;
    }

    /**
     * The areas of the application the user may open: the workspace items after
     * the first (home), for the cards of the home page.
     *
     * @return list<array{label: string, href: string, icon: string, title: ?string, description: ?string, external: bool, can: ?string, active: bool}>
     */
    public function areas(): array
    {
        $workspace = collect($this->groups())->firstWhere('key', 'workspace');

        return array_slice($workspace['items'] ?? [], 1);
    }

    /**
     * The screens of the admin area the user may open, for the card on Home.
     *
     * @return list<array{label: string, href: string, icon: string, title: ?string, description: ?string, external: bool, can: ?string, active: bool}>
     */
    public function administration(): array
    {
        return collect($this->groups())
            ->reject(fn (array $group) => $group['key'] === 'workspace')
            ->flatMap(fn (array $group) => $group['items'])
            ->reject(fn (array $item) => $item['external'])
            ->values()
            ->all();
    }

    /**
     * The same entries as a flat list, for the command palette.
     *
     * @return list<array{label: string, section: string, href: string, external: bool}>
     */
    public function pages(): array
    {
        $pages = [];

        foreach ($this->groups() as $group) {
            foreach ($group['items'] as $item) {
                $pages[] = [
                    'label' => $item['label'],
                    'section' => $group['label'],
                    'href' => $item['href'],
                    'external' => $item['external'],
                ];
            }
        }

        return $pages;
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array{label: string, href: string, icon: string, title: ?string, description: ?string, external: bool, can: ?string, active: bool}|null
     */
    private function resolve(array $item): ?array
    {
        if (isset($item['can']) && ! Gate::allows($item['can'])) {
            return null;
        }

        // Reached another way: the area's page links to its management screen.
        if (isset($item['unless']) && Gate::allows($item['unless'])) {
            return null;
        }

        // Licensing off: the membership screens and the areas that need a plan are gone.
        if (! config('protection.enabled') && (($item['licensing'] ?? false)
            || array_key_exists((string) ($item['can'] ?? ''), (array) config('permissions.entitlements')))) {
            return null;
        }

        $route = $item['route'] ?? null;

        if ($route !== null && ! Route::has($route)) {
            return null;
        }

        return [
            'label' => __($item['label']),
            'href' => $route !== null ? route($route) : $item['url'],
            'icon' => $item['icon'] ?? 'dashboard',
            'title' => $item['title'] ?? null,
            'description' => isset($item['description']) ? __($item['description']) : null,
            'external' => $route === null,
            'can' => $item['can'] ?? null,
            'active' => $route !== null && request()->routeIs($route, ...($item['active'] ?? [])),
        ];
    }
}
