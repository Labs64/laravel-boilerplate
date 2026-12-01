<?php

namespace App\Providers;

use App\Models\Auth\User\User;
use App\Policies\Backend\BackendPolicy;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Keeps indexes within the limits of older MySQL/MariaDB installations.
        Schema::defaultStringLength(191);

        Paginator::defaultView('partials.pagination');

        // One password rule for registration, password reset and the admin area.
        Password::defaults(fn () => Password::min(8));

        // "backend" is not a model; the policy guards the whole admin area.
        Gate::policy('backend', BackendPolicy::class);

        Gate::define('viewLogViewer', fn (User $user) => $user->hasRole('administrator'));

        Route::bind('user_by_code', fn (string $code) => User::where('confirmation_code', $code)->firstOrFail());
        Route::bind('user_by_email', fn (string $email) => User::where('email', $email)->firstOrFail());

        // Listeners in app/Listeners are discovered automatically from the
        // type of their handle() argument, so there is nothing to register.
    }
}
