<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MembershipController as AdminMembershipController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\ConfirmController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Auth\SocialLoginController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MembershipController;
use App\Http\Controllers\TourController;
use Illuminate\Support\Facades\Route;

/*
 * Authentication
 */
Route::get('login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('login', [LoginController::class, 'login']);
Route::post('logout', [LoginController::class, 'logout'])->name('logout');

if (config('auth.users.registration')) {
    Route::get('register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('register', [RegisterController::class, 'register'])->middleware('throttle:registration');
}

Route::get('password/reset', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('password/email', [ForgotPasswordController::class, 'sendResetLinkEmail'])
    ->middleware('throttle:password-reset')
    ->name('password.email');
Route::get('password/reset/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
Route::post('password/reset', [ResetPasswordController::class, 'reset'])->name('password.update');

if (config('auth.users.confirm_email')) {
    Route::get('confirm/{user_by_code}', [ConfirmController::class, 'confirm'])->name('confirm');
    Route::get('confirm/resend/{email}', [ConfirmController::class, 'sendEmail'])
        ->middleware('throttle:6,1')
        ->name('confirm.send');
}

Route::get('social/redirect/{provider}', [SocialLoginController::class, 'redirect'])
    ->whereIn('provider', SocialLoginController::PROVIDERS)
    ->middleware('throttle:social')
    ->name('social.redirect');
Route::get('social/login/{provider}', [SocialLoginController::class, 'login'])
    ->whereIn('provider', SocialLoginController::PROVIDERS)
    ->middleware('throttle:social')
    ->name('social.login');

/*
 * The signed-in user's own account
 */
Route::middleware('auth')->group(function () {
    // Guided tours: a page's tour is finished once, per user.
    Route::post('tours/{tour}', TourController::class)->where('tour', '[a-z][a-z0-9-]{0,39}')->name('tours.complete');

    Route::get('account', [AccountController::class, 'show'])->name('account');
    Route::put('account', [AccountController::class, 'update'])->name('account.update');
    Route::put('account/password', [AccountController::class, 'updatePassword'])->name('account.password');
    Route::delete('account', [AccountController::class, 'destroy'])->name('account.destroy');

    Route::get('account/social/{provider}', [AccountController::class, 'linkProvider'])
        ->whereIn('provider', SocialLoginController::PROVIDERS)
        ->name('account.social.link');
    Route::delete('account/social/{provider}', [AccountController::class, 'unlinkProvider'])
        ->whereIn('provider', SocialLoginController::PROVIDERS)
        ->name('account.social.unlink');
    Route::post('account/confirm/{provider}', [AccountController::class, 'confirmIdentity'])
        ->whereIn('provider', SocialLoginController::PROVIDERS)
        ->name('account.confirm');
    Route::delete('account/sessions/{session}', [AccountController::class, 'destroySession'])->name('account.sessions.destroy');
});

/*
 * Administration
 */
Route::prefix('admin')->name('admin.')->middleware('admin')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('dashboard/log-chart', [DashboardController::class, 'getLogChartData'])->name('dashboard.log.chart');
    Route::get('dashboard/registration-chart', [DashboardController::class, 'getRegistrationChartData'])->name('dashboard.registration.chart');

    Route::get('users', [UserController::class, 'index'])->name('users');
    Route::get('users/restore', [UserController::class, 'restore'])->name('users.restore');
    Route::get('users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('users', [UserController::class, 'store'])->name('users.store');
    Route::post('users/{id}/restore', [UserController::class, 'restoreUser'])->name('users.restore-user');
    Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');
    Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('users/{id}/destroy', [UserController::class, 'destroy'])->name('users.destroy');

    Route::get('membership', [AdminMembershipController::class, 'index'])->name('membership');
    Route::post('membership/{user}/repeat', [AdminMembershipController::class, 'repeat'])->name('membership.repeat');
});

/*
 * CRUD screens of the CRUD engine. config/gentelella.php puts them behind the
 * "admin" middleware group.
 */
Route::gentelella('admin/roles', RoleController::class, ['except' => ['show', 'reorder', 'saveReorder']]);

Route::get('/', [HomeController::class, 'index']);

/*
 * Membership, protected by Labs64 NetLicensing
 */
Route::name('protection.')->group(function () {
    Route::get('membership', [MembershipController::class, 'index'])
        ->name('membership')
        ->middleware('protection:'.config('protection.membership.product_module_number').',protection.membership.failed');

    Route::middleware('auth')->group(function () {
        Route::get('membership/access-denied', [MembershipController::class, 'failed'])->name('membership.failed');
        Route::get('membership/clear-cache', [MembershipController::class, 'clearValidationCache'])->name('membership.clear_validation_cache');
    });
});
