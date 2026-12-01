<?php

use Laravel\Fortify\Features;

/*
 * Laravel Fortify provides sign-in with two-factor codes and passkeys. Its
 * routes are declared in routes/web.php and its pages are ours, so only the
 * settings that matter are listed here. app/Providers/FortifyServiceProvider.php
 * connects it to the sign-in rules of the application.
 */
return [
    'guard' => 'web',
    'middleware' => ['web'],
    'auth_middleware' => 'auth',
    'passwords' => 'users',
    'username' => 'email',
    'email' => 'email',
    'views' => false,

    // Where a user goes after signing in, unless they were sent to sign in by another page.
    'home' => '/',

    // Addresses keep the letter case they were registered with.
    'lowercase_usernames' => false,

    // Named limiters are defined in AppServiceProvider. Sign-in uses Fortify's own: 5 attempts a minute for each address and visitor.
    'limiters' => [
        'login' => null,
        'two-factor' => 'two-factor',
        'passkeys' => 'passkeys',
    ],

    // Changing two-factor authentication or passkeys asks for the password again.
    'features' => [
        Features::twoFactorAuthentication(['confirm' => true, 'confirmPassword' => true]),
        Features::passkeys(['confirmPassword' => true]),
    ],

    // Passkeys belong to this address. Set PASSKEYS_RELYING_PARTY_ID when the application is served from a subdomain of the domain they should work on.
    'passkeys' => [
        'relying_party_id' => env('PASSKEYS_RELYING_PARTY_ID') ?: parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST),
        'allowed_origins' => [env('APP_URL', 'http://localhost')],
        'user_handle_secret' => env('PASSKEYS_USER_HANDLE_SECRET') ?: env('APP_KEY'),
        'timeout' => 60000,
    ],
];
