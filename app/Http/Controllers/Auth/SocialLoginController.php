<?php

namespace App\Http\Controllers\Auth;

use App\Events\Auth\SocialLogin;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\Controller;
use App\Http\Responses\LoginResponse;
use App\Models\Auth\Role\Role;
use App\Models\Auth\User\SocialAccount;
use App\Models\Auth\User\User;
use App\Notifications\Auth\ConfirmEmail;
use App\Support\TwoFactorChallenge;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\One\AbstractProvider as OAuth1Provider;
use Laravel\Socialite\Two\AbstractProvider;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

class SocialLoginController extends Controller
{
    public const PROVIDERS = ['bitbucket', 'facebook', 'github', 'google', 'linkedin', 'twitter'];

    /**
     * Providers that have credentials, in the order the sign-in page offers them.
     *
     * @return list<string>
     */
    public static function configuredProviders(): array
    {
        return array_values(array_filter(
            self::PROVIDERS,
            fn (string $provider) => config("services.{$provider}.client_id") && config("services.{$provider}.client_secret"),
        ));
    }

    /**
     * Where to redirect users after registration.
     *
     * @var string
     */
    protected $redirectTo = '/';

    /**
     * Get the guard to be used during socail login.
     *
     * @return StatefulGuard
     */
    protected function guard()
    {
        return Auth::guard();
    }

    /**
     * A new account for a provider's user.
     *
     * @param  array{name: ?string, email: string, confirmed?: bool, placeholder?: bool}  $data
     */
    protected function create(array $data): User
    {
        /** @var User $user */
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => bcrypt(Str::random(40)),
            'confirmation_code' => (string) Str::uuid(),
            'confirmed' => $data['confirmed'] ?? true,
            'active' => true,
        ]);

        if ($data['placeholder'] ?? false) {
            $user->forceFill(['email_is_placeholder' => true])->save();
        }

        if (config('auth.users.default_role')) {
            $user->roles()->attach(Role::firstOrCreate(['name' => config('auth.users.default_role')]));
        }

        return $user;
    }

    /** Sends the user to the provider. */
    public function redirect(string $provider): SymfonyRedirectResponse
    {
        abort_unless(in_array($provider, self::configuredProviders(), true), 404);

        /** @var AbstractProvider|OAuth1Provider $socialite */
        $socialite = Socialite::driver($provider);

        $scopes = config('services.'.$provider.'.scopes');
        $with = config('services.'.$provider.'.with');
        $fields = config('services.'.$provider.'.fields');

        if ($scopes) {
            $socialite->scopes($scopes);
        }
        if ($with) {
            $socialite->with($with);
        }
        if ($fields && method_exists($socialite, 'fields')) {
            $socialite->fields($fields);
        }

        return $socialite->redirect();
    }

    /** The provider's answer: signs the user in, links the provider or confirms who they are. */
    public function login(string $provider): RedirectResponse
    {
        abort_unless(in_array($provider, self::configuredProviders(), true), 404);

        $socialite = Socialite::driver($provider);

        // A cancelled consent screen, an expired state or an error from the provider.
        try {
            /** @var \Laravel\Socialite\One\User|\Laravel\Socialite\Two\User $socialUser */
            $socialUser = $socialite->user();
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('login')->withErrors(['email' => __('auth.social_failed')]);
        }

        // Started from the account page: prove who is signed in.
        if (session()->pull('social_confirm') === $provider && auth()->check()) {
            return $this->confirmCurrentUser($provider, $socialUser);
        }

        // Started from the account page: attach the provider instead of signing in.
        if (session()->pull('social_link') && auth()->check()) {
            return $this->linkCurrentUser($provider, $socialUser);
        }

        $account = SocialAccount::whereProvider($provider)
            ->whereProviderId($socialUser->getId())
            ->first();

        // User email may not provided.
        $email = $socialUser->getEmail() ?: $socialUser->getId().'@'.$provider.'.com';

        // Deleted accounts are found too: their address is still taken, and
        // an administrator may restore them.
        $user = $account ? User::withTrashed()->find($account->user_id) : null;
        $existing = $user ?? User::withTrashed()->whereEmailIs($email)->first();

        // Matching an address is no proof of owning the account behind it,
        // unless the provider has verified that address.
        if (! $user && $existing && ! $this->hasVerifiedEmail($provider, $socialUser)) {
            return redirect(route('login'))->withErrors(['email' => __('auth.social_link')]);
        }

        if ($existing?->trashed()) {
            return redirect(route('login'))->withErrors(['email' => __('auth.deleted')]);
        }

        // Refused users are turned away before anything is linked or changed.
        if ($existing && ($refusal = $existing->signInRefusal())) {
            return redirect(route('login'))->withErrors(['email' => $refusal]);
        }

        if ($user) {

            $account->token = $socialUser->token;
            $account->avatar = $socialUser->getAvatar();
            $account->save();

        } else {

            $account = new SocialAccount([
                'provider' => $provider,
                'provider_id' => $socialUser->getId(),
                'token' => $socialUser->token,
                'avatar' => $socialUser->getAvatar(),
            ]);

            $user = $existing ?? $this->create([
                'name' => $socialUser->getName(),
                'email' => $email,
                // A provider that sends no address at all cannot be confirmed by mail.
                'confirmed' => $this->hasVerifiedEmail($provider, $socialUser) || ! $socialUser->getEmail(),
                'placeholder' => ! $socialUser->getEmail(),
            ]);

            $account->user()->associate($user);
            $account->save();
        }

        // A new account from a provider that does not vouch for the address
        // waits for the confirmation mail, like a normal registration.
        if ($refusal = $user->signInRefusal()) {
            if ($user->wasRecentlyCreated) {
                $user->notify(new ConfirmEmail);
            }

            return redirect(route('login'))->withErrors(['email' => $refusal]);
        }

        // disable login with social auth form admin
        if (config('auth.socialite.except_roles') && $user->hasRoles(config('auth.socialite.except_roles'))) {
            return redirect(route('login'))->withErrors(['email' => __('auth.social')]);
        }

        session([config('auth.socialite.session_name') => $provider]);

        // fire social login event
        event(new SocialLogin($user, $provider, $socialite));

        // A user with two-factor authentication gives the code as well.
        if ($challenge = TwoFactorChallenge::for(request(), $user)) {
            return $challenge;
        }

        $this->guard()->login($user);

        return $this->sendLoginResponse();
    }

    /**
     * Remember that the signed-in user has just shown access to a linked
     * provider account. This stands in for a password the user does not have.
     *
     * @param  \Laravel\Socialite\One\User|\Laravel\Socialite\Two\User  $socialUser
     */
    protected function confirmCurrentUser(string $provider, $socialUser): RedirectResponse
    {
        /** @var User $user */
        $user = auth()->user();

        if (! $user->providers()->where('provider', $provider)->where('provider_id', $socialUser->getId())->exists()) {
            return redirect()->route('account')->withErrors(['social' => __('views.account.social.other_identity')]);
        }

        session([AccountController::CONFIRMATION => ['user' => $user->id, 'at' => now()->timestamp]]);

        return redirect()->route('account')->with('status', __('views.account.delete.confirmed'));
    }

    /**
     * Attach a provider account to the signed-in user.
     *
     * @param  \Laravel\Socialite\One\User|\Laravel\Socialite\Two\User  $socialUser
     */
    protected function linkCurrentUser(string $provider, $socialUser): RedirectResponse
    {
        $user = auth()->user();

        $account = SocialAccount::whereProvider($provider)
            ->whereProviderId($socialUser->getId())
            ->first();

        if ($account && $account->user_id !== $user->id) {
            return redirect()->route('account')->withErrors(['social' => __('views.account.social.taken')]);
        }

        $account ?? $user->providers()->create([
            'provider' => $provider,
            'provider_id' => $socialUser->getId(),
            'token' => $socialUser->token,
            'avatar' => $socialUser->getAvatar(),
        ]);

        return redirect()->route('account')->with('status', __('views.account.social.linked'));
    }

    /**
     * Whether the provider vouches for the email address it sent.
     *
     * @param  \Laravel\Socialite\One\User|\Laravel\Socialite\Two\User  $socialUser
     */
    protected function hasVerifiedEmail(string $provider, $socialUser): bool
    {
        $trusted = config('auth.socialite.verified_email_providers', []);

        if (! $socialUser->getEmail() || ! array_key_exists($provider, $trusted)) {
            return false;
        }

        // Some providers send both kinds of address and say which is which.
        $flag = $trusted[$provider];

        return $flag === null || filter_var($socialUser->getRaw()[$flag] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    /** Where the user goes after signing in with a provider. */
    protected function sendLoginResponse(): RedirectResponse
    {
        return $this->socialAuthenticated($this->guard()->user())
            ?: LoginResponse::redirectAfterSignIn($this->guard()->user());
    }

    /** Override to answer differently after a social sign-in; null keeps the usual redirect. */
    protected function socialAuthenticated(User $user): ?RedirectResponse
    {
        return null;
    }
}
