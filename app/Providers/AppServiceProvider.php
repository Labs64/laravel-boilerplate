<?php

namespace App\Providers;

use App\Http\Controllers\Auth\SocialLoginController;
use App\Models\Auth\Role\Role;
use App\Models\Auth\User\User;
use App\Models\CustomPermission;
use App\Observers\RoleObserver;
use App\Policies\Backend\BackendPolicy;
use App\Support\EmailUserProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Keeps indexes within the limits of older MySQL/MariaDB installations.
        Schema::defaultStringLength(191);

        Role::observe(RoleObserver::class);

        $this->anchorSocialCallbacksToAppUrl();

        Paginator::defaultView('partials.pagination');

        // One password rule for registration, password reset and the admin area.
        Password::defaults(fn () => Password::min(8));

        // The "users" provider of config/auth.php: addresses are found whatever their case.
        Auth::provider('eloquent-email', fn ($app, array $config) => new EmailUserProvider($app['hash'], $config['model']));

        // "backend" is not a model; the policy guards the whole admin area.
        Gate::policy('backend', BackendPolicy::class);

        // The permissions administrators added on the Permissions screen join the built-in ones.
        CustomPermission::merge();

        // One ability for each permission, so that routes, menus and views can ask "can:users.manage".
        foreach (array_keys(config('permissions.list')) as $permission) {
            Gate::define($permission, fn (User $user) => $user->hasPermission($permission));
        }

        // The administration groups of the sidebar and the card on Home.
        Gate::define('admin-area', fn (User $user) => $user->active && $user->mayEnterAdminArea());
        Gate::define('viewLogViewer', fn (User $user) => $user->hasPermission('logs.view'));

        Route::bind('user_by_code', fn (string $code) => User::where('confirmation_code', $code)->firstOrFail());

        // Sign-in has its own limit in Fortify. These cover the other ways in.
        RateLimiter::for('registration', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('password-reset', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('two-factor', fn (Request $request) => Limit::perMinute(5)->by((string) $request->session()->get('login.id')));
        RateLimiter::for('passkeys', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('social', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(config('api.rate_limit'))->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

        // An API token is a way of signing in: it works only while its user may sign in.
        Sanctum::authenticateAccessTokensUsing(
            fn (PersonalAccessToken $token, bool $isValid) => $isValid
                && $token->tokenable instanceof User
                && $token->tokenable->signInRefusal() === null,
        );

        // Listeners in app/Listeners are discovered automatically from the
        // type of their handle() argument, so there is nothing to register.
    }

    /**
     * A relative callback address would otherwise take its host from the request.
     */
    private function anchorSocialCallbacksToAppUrl(): void
    {
        foreach (SocialLoginController::PROVIDERS as $provider) {
            $redirect = (string) config("services.{$provider}.redirect");

            if (str_starts_with($redirect, '/')) {
                config(["services.{$provider}.redirect" => rtrim((string) config('app.url'), '/').$redirect]);
            }
        }
    }
}
