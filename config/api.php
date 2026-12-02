<?php

return [
    /*
    |--------------------------------------------------------------------------
    | API
    |--------------------------------------------------------------------------
    |
    | A JSON API under /api/v1, for tokens that users create on their account
    | page (Laravel Sanctum). Off by default: every address answers 404.
    |
    | A token does what both its user and its abilities allow: each ability is
    | a permission from config/permissions.php, and a user can only give a
    | token permissions they have. Losing a permission, or the right to sign
    | in, stops the token from using it.
    |
    | "product_module" puts the whole API behind a NetLicensing licence, like
    | the "protection" middleware does for pages. Read when routes are loaded.
    |
    */

    'enabled' => (bool) env('API_ENABLED', false),

    'product_module' => env('API_PRODUCT_MODULE'),

    // Requests a minute, per token user.
    'rate_limit' => (int) env('API_RATE_LIMIT', 60),
];
