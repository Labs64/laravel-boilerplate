<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Labs64 NetLicensing Connection Settings
    |--------------------------------------------------------------------------
    |
    | Your username and password for connecting with Labs64 NetLicensing RESTFul
    | If you don`t have account sign up in https://ui.netlicensing.io/#/register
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
        'username' => env('NETLICENSING_USERNAME', 'laravel'),
        'password' => env('NETLICENSING_PASSWORD', 'laravel'),
        'api_key' => env('NETLICENSING_APIKEY'),
        'security_mode' => env('NETLICENSING_SECURITY_MODE', 'APIKEY'), // Allowed values: BASIC_AUTH|APIKEY
    ],

    /*
    |--------------------------------------------------------------------------
    | App product number
    |--------------------------------------------------------------------------
    |
    | Your app product number
    | If you don`t have product, create a new product at https://ui.netlicensing.io/#/products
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

    'membership' => [
        'product_module_number' => env('NETLICENSING_PRODUCT_MODULE_NUMBER'),
    ],

];
