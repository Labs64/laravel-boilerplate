<?php

namespace App\Providers;

use App\Http\Responses\LoginResponse;
use App\Models\Auth\User\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;
use Laravel\Fortify\Fortify;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\Passkeys;

/**
 * Connects Laravel Fortify (two-factor codes and passkeys) to the sign-in rules.
 * Its routes are in routes/web.php; every way of signing in asks
 * User::signInRefusal() before it signs anyone in.
 */
class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // The routes we want are declared in routes/web.php.
        Fortify::ignoreRoutes();

        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
        $this->app->singleton(TwoFactorLoginResponseContract::class, LoginResponse::class);
    }

    public function boot(): void
    {
        Fortify::twoFactorChallengeView(fn () => view('auth.two-factor-challenge'));
        Fortify::confirmPasswordView(fn () => view('auth.confirm-password'));

        // The sign-in form: the password, then the sign-in rules, then (if the
        // user has two-factor authentication) the code.
        Fortify::authenticateUsing(function (Request $request): ?User {
            $provider = Auth::guard()->getProvider();
            $credentials = ['email' => $request->input('email')];
            $password = (string) $request->input('password');

            /** @var User|null $user */
            $user = is_string($credentials['email']) ? $provider->retrieveByCredentials($credentials) : null;

            if (! $user || ! $provider->validateCredentials($user, ['password' => $password])) {
                return null;
            }

            $provider->rehashPasswordIfRequired($user, ['password' => $password]);

            if ($refusal = $user->signInRefusal()) {
                throw ValidationException::withMessages([Fortify::username() => $refusal]);
            }

            return $user;
        });

        // A passkey signs a user in without the password, so it asks too.
        Passkeys::authorizeLoginUsing(fn (Request $request, PasskeyUser $user) => $user instanceof User && $user->signInRefusal() === null);
    }
}
