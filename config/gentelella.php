<?php

use App\Http\Middleware\SupportCrudSearchOnMySql;

/*
 * colorlibhq/gentelella-laravel provides the CRUD engine (ResourceController,
 * server-side tables, "php artisan gentelella:crud"). The admin shell, menu,
 * sign-in screens and error pages are this application's own, so only the
 * settings that matter here are listed.
 */
return [
    // Applied to every route registered with Route::gentelella(). The package
    // default is "web" only, which would publish a CRUD screen to everyone.
    // The last entry makes table search work on MariaDB and MySQL.
    'middleware' => ['web', 'admin', SupportCrudSearchOnMySql::class],

    // The package's own sign-in screens and demo pages stay off.
    'auth' => ['enabled' => false],
    'demo' => false,
];
