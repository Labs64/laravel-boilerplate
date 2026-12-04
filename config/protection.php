<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Labs64 NetLicensing
    |--------------------------------------------------------------------------
    |
    | Plans that users buy in the NetLicensing Shop, and areas that open only
    | while NetLicensing validates the plan. .env.example explains the three ways
    | to run it (off, test mode, real); the setup guide (guide_url below) the steps
    | from a NetLicensing vendor account to your own product and plans.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Licensing on or off
    |--------------------------------------------------------------------------
    |
    | Off, the application is a plain portal: no plan is shown, the membership
    | pages do not exist, and whatever needs a plan stays closed (only the
    | except_roles below pass). On by default, so that an installation that sells
    | plans keeps doing so after an upgrade; .env.example turns it off.
    |
    */

    'enabled' => (bool) env('NETLICENSING_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Driver
    |--------------------------------------------------------------------------
    |
    | "netlicensing" asks NetLicensing. "fake" answers from the settings below,
    | with no network and no account, to develop and test the member area. It
    | refuses to run in production.
    |
    */

    'driver' => env('NETLICENSING_DRIVER', 'netlicensing'),

    'fake' => [
        // What the answer is for everybody: valid, invalid, expired or error.
        'default' => env('NETLICENSING_FAKE_STATE', 'valid'),
        // The same by e-mail address, for example ['jane@example.com' => 'expired'].
        'users' => [],
        // The modules that are answered for; the module of the membership page when empty.
        'modules' => [],
        // The features of the simulated Pricing Table plan: true or false for a feature,
        // a number for a quota (-1: unlimited). Leave one out to see a refusal.
        'features' => ['REPORTS' => true, 'PROJECTS' => 5],
        // Where the link to the shop leads; the membership page when empty.
        'shop_url' => env('NETLICENSING_FAKE_SHOP_URL'),
        // Minutes an answer is kept, as NetLicensing's "ttl".
        'ttl' => 5,
        // The plans the membership page lists.
        'plans' => [
            ['name' => 'Monthly', 'price' => 9, 'currency' => 'EUR'],
            ['name' => 'Yearly', 'price' => 90, 'currency' => 'EUR'],
        ],
    ],

    'connection' => [
        // Only for BASIC_AUTH: the login of your NetLicensing account.
        'username' => env('NETLICENSING_USERNAME'),
        'password' => env('NETLICENSING_PASSWORD'),
        'api_key' => env('NETLICENSING_APIKEY'),
        'security_mode' => env('NETLICENSING_SECURITY_MODE', 'APIKEY'), // Allowed values: BASIC_AUTH|APIKEY
    ],

    /*
    |--------------------------------------------------------------------------
    | App product number
    |--------------------------------------------------------------------------
    |
    | The number of your product in NetLicensing. Create one at
    | https://ui.netlicensing.io/#/products, step by step in the guide below.
    |
    */

    'product_number' => env('NETLICENSING_PRODUCT_NUMBER'),

    'defaults' => [
        /**
         * If you enable auto licensee creation, the user model data will be transferred to create the licensee
         * By default:
         * Licensee Number -> user email
         * Licensee Name -> user name
         */
        'licensee' => [
            'number' => 'email',
            'name' => 'name',
        ],
        'shop' => [
            'success_url' => env('NETLICENSING_SHOP_SUCCESS_URL'),
            'success_url_title' => env('NETLICENSING_SHOP_SUCCESS_URL_TITLE', 'Return to Laravel Boilerplate'),
            'cancel_url' => env('NETLICENSING_SHOP_CANCEL_URL'),
            'cancel_url_title' => env('NETLICENSING_SHOP_CANCEL_URL_TITLE', 'Cancel and return to Laravel Boilerplate'),
            /*
             * NetLicensing refuses return addresses on localhost or an IP address. A local
             * installation sends this name instead: it points to 127.0.0.1 in public DNS,
             * and ReturnFromShop sends the visitor on to APP_URL, where their session is.
             */
            'local_return_host' => env('NETLICENSING_SHOP_LOCAL_RETURN_HOST', 'localtest.me'),
        ],
    ],

    /**
     * Skip validation if user has one of the role(-s)
     */
    'except_roles' => ['administrator'],

    /**
     * The plans the membership page lists, written by hand:
     * [['name' => 'Gold', 'description' => '...', 'price' => 49, 'currency' => 'EUR']].
     * When empty, they are read from the license templates of the membership
     * module, which needs an API key whose role may read them (the demo key
     * may not: the page then says so).
     */
    'plans' => [],

    /*
     * The Subscription module the membership page checks. In test mode an empty
     * setting stands for a simulated module, so the member area works with no account.
     */
    'membership' => [
        'product_module_number' => env('NETLICENSING_PRODUCT_MODULE_NUMBER')
            ?: (env('NETLICENSING_DRIVER') === 'fake' ? 'FAKE-SUBSCRIPTION' : null),
    ],

    /*
     * Optional: the Pricing Table module. Its plans carry features (on or off) and
     * quotas; an entitlement in config/permissions.php may name one feature:
     * 'reports.view' => ['protection.pricing.product_module_number', 'REPORTS'].
     * In test mode an empty setting stands for a simulated module.
     */
    'pricing' => [
        'product_module_number' => env('NETLICENSING_PRICING_MODULE_NUMBER')
            ?: (env('NETLICENSING_DRIVER') === 'fake' ? 'FAKE-PRICING' : null),
    ],

    /*
     * The step-by-step guide: from a NetLicensing vendor account to plans in this application.
     */
    'guide_url' => 'https://github.com/Labs64/laravel-boilerplate/wiki/NetLicensing-Setup',

];
