<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\ActivityController;
use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\CustomPermissionController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MembershipController as AdminMembershipController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AnnouncementsController;
use App\Http\Controllers\ApiTokenController;
use App\Http\Controllers\Auth\ConfirmController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Auth\SocialLoginController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\LicensedExampleController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MembershipController;
use App\Http\Controllers\TourController;
use App\Http\Middleware\EnsureChallengedUserMaySignIn;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;
use Laravel\Fortify\Http\Controllers\ConfirmablePasswordController;
use Laravel\Fortify\Http\Controllers\ConfirmedPasswordStatusController;
use Laravel\Fortify\Http\Controllers\ConfirmedTwoFactorAuthenticationController;
use Laravel\Fortify\Http\Controllers\RecoveryCodeController;
use Laravel\Fortify\Http\Controllers\TwoFactorAuthenticatedSessionController;
use Laravel\Fortify\Http\Controllers\TwoFactorAuthenticationController;
use Laravel\Passkeys\Http\Controllers\PasskeyLoginController;
use Laravel\Passkeys\Http\Controllers\PasskeyRegistrationController;

/*
 * Authentication
 */
Route::get('login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('login', [AuthenticatedSessionController::class, 'store'])->middleware('guest')->name('login.store');
Route::post('logout', [LoginController::class, 'logout'])->name('logout');

if (config('auth.users.registration')) {
    Route::get('register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('register', [RegisterController::class, 'register'])->middleware('throttle:registration')->name('register.store');
}

/*
 * Two-factor codes and passkeys, by Laravel Fortify. Its controllers, our
 * addresses and rules (see FortifyServiceProvider). Changing them asks for the
 * password again ("password.confirm").
 */
Route::middleware('guest')->group(function () {
    Route::get('two-factor-challenge', [TwoFactorAuthenticatedSessionController::class, 'create'])->name('two-factor.login');
    Route::post('two-factor-challenge', [TwoFactorAuthenticatedSessionController::class, 'store'])
        ->middleware(['throttle:two-factor', EnsureChallengedUserMaySignIn::class])
        ->name('two-factor.login.store');

    Route::get('passkeys/login/options', [PasskeyLoginController::class, 'index'])->middleware('throttle:passkeys')->name('passkey.login-options');
    Route::post('passkeys/login', [PasskeyLoginController::class, 'store'])->middleware('throttle:passkeys')->name('passkey.login');
});

Route::middleware('auth')->group(function () {
    Route::get('user/confirm-password', [ConfirmablePasswordController::class, 'show'])->name('password.confirm');
    Route::post('user/confirm-password', [ConfirmablePasswordController::class, 'store'])->name('password.confirm.store');
    Route::get('user/confirmed-password-status', [ConfirmedPasswordStatusController::class, 'show'])->name('password.confirmation');

    Route::middleware('password.confirm')->group(function () {
        Route::post('user/two-factor-authentication', [TwoFactorAuthenticationController::class, 'store'])->name('two-factor.enable');
        Route::post('user/confirmed-two-factor-authentication', [ConfirmedTwoFactorAuthenticationController::class, 'store'])->name('two-factor.confirm');
        Route::delete('user/two-factor-authentication', [TwoFactorAuthenticationController::class, 'destroy'])->name('two-factor.disable');
        Route::post('user/two-factor-recovery-codes', [RecoveryCodeController::class, 'store'])->name('two-factor.regenerate-recovery-codes');

        Route::get('user/passkeys/options', [PasskeyRegistrationController::class, 'index'])->middleware('throttle:passkeys')->name('passkey.registration-options');
        Route::post('user/passkeys', [PasskeyRegistrationController::class, 'store'])->middleware('throttle:passkeys')->name('passkey.store');
        Route::delete('user/passkeys/{passkey}', [PasskeyRegistrationController::class, 'destroy'])->name('passkey.destroy');

        // API tokens (config/api.php)
        Route::post('account/api-tokens', [ApiTokenController::class, 'store'])->name('api-tokens.store');
        Route::delete('account/api-tokens/{token}', [ApiTokenController::class, 'destroy'])->whereNumber('token')->name('api-tokens.destroy');
    });
});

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

    Route::post('impersonation/stop', [ImpersonationController::class, 'stop'])->name('impersonation.stop');
    Route::get('account', [AccountController::class, 'show'])->name('account');
    Route::get('account/confirm-password', [AccountController::class, 'confirmPassword'])->name('account.confirm-password');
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
    Route::get('/', [DashboardController::class, 'index'])->middleware('can:admin.access')->name('dashboard');
    Route::get('dashboard/log-chart', [DashboardController::class, 'getLogChartData'])->middleware('can:logs.view')->name('dashboard.log.chart');
    Route::get('dashboard/registration-chart', [DashboardController::class, 'getRegistrationChartData'])->middleware('can:admin.access')->name('dashboard.registration.chart');

    // Each screen needs its permission (config/permissions.php); the admin group already needs "admin.access".
    Route::middleware('can:users.manage')->group(function () {
        Route::get('users', [UserController::class, 'index'])->name('users');
        Route::post('users/{user}/impersonate', [ImpersonationController::class, 'start'])->name('users.impersonate');
        Route::post('users/{user}/invite', [UserController::class, 'resendInvite'])->name('users.invite');
        Route::get('users/restore', [UserController::class, 'restore'])->name('users.restore');
        Route::get('users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('users', [UserController::class, 'store'])->name('users.store');
        Route::post('users/{id}/restore', [UserController::class, 'restoreUser'])->name('users.restore-user');
        Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('users/{id}/destroy', [UserController::class, 'destroy'])->name('users.destroy');
    });

    Route::middleware(['licensing', 'can:membership.manage'])->group(function () {
        Route::get('membership', [AdminMembershipController::class, 'index'])->name('membership');
        Route::post('membership/{user}/repeat', [AdminMembershipController::class, 'repeat'])->name('membership.repeat');
    });

    Route::get('activity', [ActivityController::class, 'index'])->middleware('can:activity.view')->name('activity');

    Route::middleware('can:roles.manage')->group(function () {
        // Who may do what: by permission, a few roles side by side, a review, and a CSV.
        Route::get('permissions', [PermissionController::class, 'index'])->name('permissions');
        Route::get('permissions/compare', [PermissionController::class, 'compare'])->name('permissions.compare');
        Route::get('permissions/review', [PermissionController::class, 'review'])->name('permissions.review');
        Route::post('permissions/review', [PermissionController::class, 'reviewed'])->name('permissions.reviewed');
        Route::get('permissions/export', [PermissionController::class, 'export'])->name('permissions.export');
        // Permissions that administrators add themselves, next to the built-in ones.
        Route::get('permissions/custom', [CustomPermissionController::class, 'index'])->name('permissions.custom');
        Route::post('permissions/custom', [CustomPermissionController::class, 'store'])->name('permissions.custom.store');
        Route::delete('permissions/custom/{customPermission}', [CustomPermissionController::class, 'destroy'])->name('permissions.custom.destroy');

        // Roles: what each grants and who has it (a user may have several).
        Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
        Route::get('roles/create', [RoleController::class, 'create'])->name('roles.create');
        Route::post('roles', [RoleController::class, 'store'])->name('roles.store');
        Route::get('roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
        Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update');
        Route::delete('roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
        Route::post('roles/{role}/duplicate', [RoleController::class, 'duplicate'])->name('roles.duplicate');
        Route::post('roles/{role}/members', [RoleController::class, 'addMembers'])->name('roles.members.store');
        Route::delete('roles/{role}/members/{user}', [RoleController::class, 'removeMember'])->name('roles.members.destroy');
    });
});

/*
 * CRUD screens of the CRUD engine. config/gentelella.php puts them behind the
 * "admin" middleware group; each controller adds the permission it needs.
 */
Route::gentelella('admin/announcements', AnnouncementController::class, ['except' => ['show', 'reorder', 'saveReorder']]);

Route::get('/', [HomeController::class, 'index']);

/*
 * The terms and the privacy policy; they answer 404 while config/legal.php has them off.
 */
Route::get('terms', LegalController::class)->defaults('page', 'terms')->name('legal.terms');
Route::get('privacy', LegalController::class)->defaults('page', 'privacy')->name('legal.privacy');

/* The language the visitor chooses, kept for the session (DetectLocale). */
Route::post('locale', [LocaleController::class, 'update'])->name('locale.update');

/*
 * An example of a feature behind a licence. Two checks, in this order: the role
 * grants "members.view" (can:), and NetLicensing validates the plan ("protection"
 * names the module and the page that tells the user why they are not let in). Delete it
 * with LicensedExampleController, resources/views/member, tests/Feature/LicensedExampleTest.php
 * and the "views.example.*" texts (see .claude/skills/add-licensed-feature).
 */
Route::get('member/example', LicensedExampleController::class)
    ->middleware(['auth', 'can:members.view', 'protection:'.config('protection.membership.product_module_number').',protection.membership.failed'])
    ->name('member.example');

/*
 * The user's home page and the areas of the application. Each area asks for the
 * permission that opens it; administrators tick it for roles under Permissions.
 */
Route::middleware('auth')->group(function () {
    Route::get('home', [HomeController::class, 'home'])->name('home');
    Route::get('announcements', AnnouncementsController::class)->middleware('can:announcements.view')->name('announcements');
});

/*
 * Membership: the plan as Labs64 NetLicensing validates it, bought or extended in
 * the NetLicensing Shop. Every signed-in user sees their own.
 */
Route::name('protection.')->group(function () {
    Route::middleware(['auth', 'licensing'])->group(function () {
        Route::get('membership', [MembershipController::class, 'index'])->name('membership');
        Route::get('membership/access-denied', [MembershipController::class, 'failed'])->name('membership.failed');
        Route::post('membership/check', [MembershipController::class, 'check'])->middleware('throttle:6,1')->name('membership.check');
        Route::get('membership/clear-cache', [MembershipController::class, 'clearValidationCache'])->name('membership.clear_validation_cache');
    });
});
