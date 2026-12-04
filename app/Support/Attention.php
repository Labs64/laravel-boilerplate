<?php

namespace App\Support;

use App\Models\Auth\User\User;

/**
 * The work waiting for someone who looks after the application: accounts to
 * confirm or switch back on, and administrators without a second factor. Each
 * item is shown only to a viewer whose permissions open the screen it leads to.
 */
class Attention
{
    /**
     * @return list<array{key: string, count: int, href: string, tone: string}>
     */
    public function for(User $viewer): array
    {
        $items = [];

        if ($viewer->hasPermission('users.manage')) {
            $items[] = ['key' => 'unconfirmed', 'count' => User::where('confirmed', false)->count(), 'href' => route('admin.users'), 'tone' => 'yellow'];
            $items[] = ['key' => 'inactive', 'count' => User::where('active', false)->count(), 'href' => route('admin.users'), 'tone' => 'yellow'];
        }

        if ($viewer->hasRole('administrator')) {
            $items[] = [
                'key' => 'admins_without_two_factor',
                'count' => User::whereHas('roles', fn ($roles) => $roles->where('name', 'administrator'))->whereNull('two_factor_confirmed_at')->count(),
                'href' => route('account').'#group-security',
                'tone' => 'red',
            ];
        }

        return array_values(array_filter($items, fn (array $item) => $item['count'] > 0));
    }

    /**
     * The shortcuts this viewer may use: the screens where most work starts.
     *
     * @return list<array{key: string, href: string, icon: string}>
     */
    public function quickActions(User $viewer): array
    {
        return array_values(array_filter([
            $viewer->hasPermission('users.manage') ? ['key' => 'add_user', 'href' => route('admin.users.create'), 'icon' => 'users'] : null,
            $viewer->hasPermission('announcements.manage') ? ['key' => 'new_announcement', 'href' => route('admin.announcements.create'), 'icon' => 'megaphone'] : null,
            $viewer->hasPermission('roles.manage') ? ['key' => 'roles', 'href' => route('admin.roles.index'), 'icon' => 'shield'] : null,
            $viewer->hasPermission('activity.view') ? ['key' => 'activity', 'href' => route('admin.activity'), 'icon' => 'restore'] : null,
        ]));
    }
}
