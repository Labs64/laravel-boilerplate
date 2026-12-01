<?php

/*
 * The admin sidebar. The same entries feed the command palette (Cmd+K / Ctrl+K).
 *
 * Each item has a "label" (a translation key or plain text), an "icon" (see
 * resources/views/components/icon.blade.php) and a target:
 *
 *   'route'  => a route name; the item is hidden while the route does not exist
 *   'url'    => an external address, opened in a new tab
 *
 * Optional:
 *   'active' => more route name patterns that highlight the item
 *   'can'    => a gate ability; the item is hidden from users who lack it
 *   'title'  => a tooltip
 */
return [
    [
        'label' => 'views.backend.section.navigation.sub_header_0',
        'items' => [
            ['label' => 'views.backend.section.navigation.menu_0_1', 'route' => 'admin.dashboard', 'icon' => 'dashboard'],
        ],
    ],
    [
        'label' => 'views.backend.section.navigation.sub_header_1',
        'items' => [
            ['label' => 'views.backend.section.navigation.menu_1_1', 'route' => 'admin.users', 'icon' => 'users', 'can' => 'users.manage', 'active' => ['admin.users.create', 'admin.users.show', 'admin.users.edit']],
            ['label' => 'views.backend.section.navigation.menu_1_3', 'route' => 'admin.users.restore', 'icon' => 'restore', 'can' => 'users.manage'],
            ['label' => 'views.backend.section.navigation.menu_1_4', 'route' => 'admin.roles.index', 'icon' => 'shield', 'can' => 'roles.manage', 'active' => ['admin.roles.*']],
            ['label' => 'views.backend.section.navigation.menu_1_5', 'route' => 'admin.permissions', 'icon' => 'lock', 'can' => 'roles.manage'],
            ['label' => 'views.backend.section.navigation.menu_1_2', 'route' => 'admin.membership', 'icon' => 'key', 'can' => 'membership.manage'],
        ],
    ],
    [
        'label' => 'views.backend.section.navigation.sub_header_2',
        'items' => [
            ['label' => 'views.backend.section.navigation.menu_2_2', 'route' => 'admin.activity', 'icon' => 'restore', 'can' => 'activity.view'],
            ['label' => 'views.backend.section.navigation.menu_2_1', 'route' => 'log-viewer.index', 'icon' => 'logs', 'can' => 'viewLogViewer'],
        ],
    ],
];
