<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Permissions
    |--------------------------------------------------------------------------
    |
    | What a role may do. The administrator role has all of them; for the other
    | roles tick them on the role's page (Roles in the admin area). The key is
    | the name used in routes ("can:users.manage"), menu entries ("can" in
    | config/menu.php), Blade (@can) and code ($user->hasPermission()). The
    | value is the key of its description in lang/en.json. Add your own here, or
    | let administrators add them under Permissions > Your permissions (stored in
    | the custom_permissions table, merged in by App\Models\CustomPermission).
    |
    */

    'list' => [
        'announcements.view' => 'permissions.announcements.view',
        'members.view' => 'permissions.members.view',
        'admin.access' => 'permissions.admin.access',
        'users.manage' => 'permissions.users.manage',
        'roles.manage' => 'permissions.roles.manage',
        'membership.manage' => 'permissions.membership.manage',
        'logs.view' => 'permissions.logs.view',
        'activity.view' => 'permissions.activity.view',
        'announcements.manage' => 'permissions.announcements.manage',
    ],

    /*
     * The permissions that open an area of the application to its users, rather
     * than a part of the admin area. The screens mark them "Opens an area", and
     * Home and the sidebar show an area only to roles that have it.
     */
    'areas' => [
        'announcements.view',
        'members.view',
    ],

    /*
    |--------------------------------------------------------------------------
    | Groups and levels
    |--------------------------------------------------------------------------
    |
    | How the screens arrange the permissions once there are many: by the part
    | of the application they belong to (the label is "permissions.groups.KEY"
    | in lang/en.json), each with its level: view, edit or manage. Picking a
    | level for a group grants every permission of that level and below. A
    | permission left out of every group is shown under "Other".
    |
    */

    'groups' => [
        'announcements' => ['permissions' => ['announcements.view' => 'view', 'announcements.manage' => 'manage']],
        'members' => ['permissions' => ['members.view' => 'view']],
        'dashboard' => ['permissions' => ['admin.access' => 'view']],
        'users' => ['permissions' => ['users.manage' => 'manage']],
        'access' => ['permissions' => ['roles.manage' => 'manage']],
        'membership' => ['permissions' => ['membership.manage' => 'manage']],
        'monitoring' => ['permissions' => ['activity.view' => 'view', 'logs.view' => 'view']],
    ],

    /*
     * Permissions that reach other people's accounts, hand out access or show
     * what may hold secrets. Granting one asks first, and the review lists who
     * holds them.
     */
    'sensitive' => [
        'users.manage',
        'roles.manage',
        'logs.view',
    ],

    /*
    |--------------------------------------------------------------------------
    | Entitlements
    |--------------------------------------------------------------------------
    |
    | A role says what a user may do; a licence says what they are entitled to
    | use. A permission listed here opens only to users whose roles grant it AND
    | whose licence for the NetLicensing product module is valid (roles in
    | protection.except_roles need none). The value is the configuration key
    | that holds the product module number, or that key and a feature of a
    | Pricing Table plan, when the plan must include the feature. Users buy or extend the licence in
    | the NetLicensing Shop; NetLicensing validates it. The route still needs
    | both checks: "can:" and the "protection" middleware (see member.example).
    |
    */

    'entitlements' => [
        'members.view' => 'protection.membership.product_module_number',
        // One feature of a Pricing Table plan: the config key of the module, then the feature.
        // 'reports.view' => ['protection.pricing.product_module_number', 'REPORTS'],
    ],
];
