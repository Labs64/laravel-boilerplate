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
 *   'active'      => more route name patterns that highlight the item
 *   'can'         => a gate ability; the item is hidden from users who lack it
 *   'unless'      => a gate ability; the item is hidden from users who have it,
 *                    when another entry already leads there
 *   'title'       => a tooltip
 *   'description' => a sentence for the card of the item on the home page
 *
 * A group may have a 'can' too, which hides all its items. Every signed-in user
 * sees this sidebar: the workspace lists the areas of the application, and the
 * administration groups appear with any administration permission (the
 * "admin-area" gate), each item with its own. An area of your own is an item in
 * the workspace with the permission that opens it; tick that permission for the
 * roles that may use it under Permissions.
 */
return [
    [
        'key' => 'workspace',
        'label' => 'views.navigation.workspace',
        'items' => [
            ['label' => 'views.navigation.home', 'route' => 'home', 'icon' => 'home'],
            ['label' => 'views.navigation.announcements', 'route' => 'announcements', 'icon' => 'megaphone', 'can' => 'announcements.view', 'active' => ['admin.announcements.*'], 'description' => 'views.navigation.announcements_description'],
            ['label' => 'views.navigation.example', 'route' => 'member.example', 'icon' => 'star', 'can' => 'members.view', 'description' => 'views.navigation.example_description'],
        ],
    ],
    [
        'label' => 'views.backend.section.navigation.sub_header_1',
        'can' => 'admin-area',
        'items' => [
            ['label' => 'views.backend.section.navigation.menu_0_1', 'route' => 'admin.dashboard', 'icon' => 'dashboard', 'can' => 'admin.access'],
            ['label' => 'views.navigation.manage_announcements', 'route' => 'admin.announcements.index', 'icon' => 'megaphone', 'can' => 'announcements.manage', 'unless' => 'announcements.view', 'active' => ['admin.announcements.*']],
            ['label' => 'views.backend.section.navigation.menu_1_1', 'route' => 'admin.users', 'icon' => 'users', 'can' => 'users.manage', 'active' => ['admin.users.create', 'admin.users.show', 'admin.users.edit']],
            ['label' => 'views.backend.section.navigation.menu_1_3', 'route' => 'admin.users.restore', 'icon' => 'restore', 'can' => 'users.manage'],
            ['label' => 'views.backend.section.navigation.menu_1_4', 'route' => 'admin.roles.index', 'icon' => 'shield', 'can' => 'roles.manage', 'active' => ['admin.roles.*']],
            ['label' => 'views.backend.section.navigation.menu_1_5', 'route' => 'admin.permissions', 'icon' => 'lock', 'can' => 'roles.manage', 'active' => ['admin.permissions.*']],
            ['label' => 'views.backend.section.navigation.menu_1_2', 'route' => 'admin.membership', 'icon' => 'key', 'can' => 'membership.manage', 'licensing' => true],
        ],
    ],
    [
        'label' => 'views.backend.section.navigation.sub_header_2',
        'can' => 'admin-area',
        'items' => [
            ['label' => 'views.backend.section.navigation.menu_2_2', 'route' => 'admin.activity', 'icon' => 'restore', 'can' => 'activity.view'],
            ['label' => 'views.backend.section.navigation.menu_2_1', 'route' => 'log-viewer.index', 'icon' => 'logs', 'can' => 'viewLogViewer'],
        ],
    ],
];
