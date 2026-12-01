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
     * @return list<array{label: string, items: list<array{label: string, href: string, icon: string, title: ?string, external: bool, active: bool}>}>
     */
    public function groups(): array
    {
        $groups = [];

        foreach ((array) config('menu') as $group) {
            $items = [];

            foreach ($group['items'] as $item) {
                if ($resolved = $this->resolve($item)) {
                    $items[] = $resolved;
                }
            }

            if ($items) {
                $groups[] = ['label' => __($group['label']), 'items' => $items];
            }
        }

        return $groups;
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
     * @return array{label: string, href: string, icon: string, title: ?string, external: bool, active: bool}|null
     */
    private function resolve(array $item): ?array
    {
        if (isset($item['can']) && ! Gate::allows($item['can'])) {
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
            'external' => $route === null,
            'active' => $route !== null && request()->routeIs($route, ...($item['active'] ?? [])),
        ];
    }
}
