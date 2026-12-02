<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Permissions
    |--------------------------------------------------------------------------
    |
    | What a role may do. The administrator role has all of them; for the other
    | roles tick the permissions in the admin area ("Permissions"). The key is
    | the name used in routes ("can:users.manage"), menu entries ("can" in
    | config/menu.php), Blade (@can) and code ($user->hasPermission()). The
    | value is the key of its description in lang/en.json. Add your own here.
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
     * than a part of the admin area. The matrix lists them first, so that an
     * administrator decides there which roles see which areas.
     */
    'areas' => [
        'announcements.view',
        'members.view',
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
    | that holds the product module number. Users buy or extend the licence in
    | the NetLicensing Shop; NetLicensing validates it. The route still needs
    | both checks: "can:" and the "protection" middleware (see member.example).
    |
    */

    'entitlements' => [
        'members.view' => 'protection.membership.product_module_number',
    ],
];
