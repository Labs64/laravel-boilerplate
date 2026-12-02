<?php

use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

/*
 * The API, under /api/v1 (config/api.php). Tokens only: users create them on
 * their account page. "token.can:..." asks that both the user and the token
 * have each permission; the admin-area ones ask for "admin.access" too.
 */
Route::prefix('v1')
    ->name('api.v1.')
    ->middleware(array_filter([
        'auth:sanctum',
        'throttle:api',
        config('api.product_module') ? 'protection:'.config('api.product_module').',protection.membership' : null,
    ]))
    ->group(function () {
        Route::get('user', [UserController::class, 'me'])->name('user');

        Route::middleware('token.can:admin.access,users.manage')->group(function () {
            Route::get('users', [UserController::class, 'index'])->name('users.index');
            Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');
        });

        Route::get('roles', [RoleController::class, 'index'])->middleware('token.can:admin.access,roles.manage')->name('roles.index');
    });
