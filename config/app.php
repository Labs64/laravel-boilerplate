<?php

use App\Helpers\Meta\Facades\MetaFacade;
use Illuminate\Support\Facades\Facade;

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application, which will be used when the
    | framework needs to place the application's name in a notification or
    | other UI elements where an application name needs to be displayed.
    |
    */

    'name' => env('APP_NAME', 'Laravel Boilerplate'),

    /*
     * The source of this starter, linked from the start page. Clear it (and
     * rewrite resources/views/welcome.blade.php) when the page becomes your own.
     */
    'repository' => 'https://github.com/Labs64/laravel-boilerplate',

    // A link to the repository with its GitHub stars in the top bar of signed-in pages.
    'repository_badge' => (bool) env('REPOSITORY_BADGE', true),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services the application utilizes. Set this in your ".env" file.
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown.
    |
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | the application so that it's available within Artisan commands.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default timezone for your application, which
    | will be used by the PHP date and date-time functions. The timezone
    | is set to "UTC" by default as it is suitable for most use cases.
    |
    */

    'timezone' => 'UTC',

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by Laravel's translation / localization methods. This option can be
    | set to any locale for which you plan to have translation strings.
    |
    */

    'locale' => env('APP_LOCALE', 'en'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is utilized by Laravel's encryption services and should be set
    | to a random, 32 character string to ensure that all encrypted values
    | are secure. You should do this prior to deploying the application.
    |
    */

    /*
     * Additional locales the browser may select, comma separated.
     * APP_ADDITIONAL_LOCALES is the name used in .env.example.
     */
    'locales' => env('APP_LOCALES', env('APP_ADDITIONAL_LOCALES')),

    /*
     * Languages written from right to left: their pages get dir="rtl".
     */
    'rtl_locales' => ['ar', 'fa', 'he', 'ur'],

    /*
     * Lists the seeded sample accounts and their passwords on the welcome page.
     * On by default in the local environment only.
     */
    'show_sample_users' => (bool) env('SHOW_SAMPLE_USERS', env('APP_ENV', 'production') === 'local'),

    /*
     * The accounts listed when sample users are shown (see UsersSeeder).
     * @var array<int, array{label: string, email: string, password: string}>
     */
    'sample_users' => [
        ['label' => 'views.welcome.admin_label', 'email' => 'admin.laravel@local.local', 'password' => 'admin'],
        ['label' => 'views.welcome.manager_label', 'email' => 'manager.laravel@local.local', 'password' => 'manager'],
        ['label' => 'views.welcome.demo_label', 'email' => 'demo.laravel@local.local', 'password' => 'demo'],
    ],

    /*
     * Reported exceptions are mailed to these addresses (comma separated).
     */
    'debug_emails' => env('APP_DEBUG_EMAILS'),

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Driver
    |--------------------------------------------------------------------------
    |
    | These configuration options determine the driver used to determine and
    | manage Laravel's "maintenance mode" status. The "cache" driver will
    | allow maintenance mode to be controlled across multiple machines.
    |
    | Supported drivers: "file", "cache", "array"
    |
    */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

    /*
     * Short class names available everywhere, in addition to Laravel's facades.
     */
    'aliases' => Facade::defaultAliases()->merge([
        'Meta' => MetaFacade::class,
    ])->toArray(),

];
