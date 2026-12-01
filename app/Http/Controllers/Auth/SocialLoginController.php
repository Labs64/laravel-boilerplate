<?php

namespace App\Http\Controllers\Auth;

use App\Events\Auth\SocialLogin;
use App\Http\Controllers\Controller;
use App\Models\Auth\Role\Role;
use App\Models\Auth\User\SocialAccount;
use App\Models\Auth\User\User;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Foundation\Auth\RedirectsUsers;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\One\AbstractProvider as OAuth1Provider;
use Laravel\Socialite\Two\AbstractProvider;

class SocialLoginController extends Controller
{
    use RedirectsUsers;

    public const PROVIDERS = ['bitbucket', 'facebook', 'github', 'google', 'linkedin', 'twitter'];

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
     * Create a new user instance after a valid registration.
     *
     * @return User
     */
    protected function create(array $data)
    {
        /** @var User $user */
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => bcrypt(Str::random(40)),
            'confirmation_code' => (string) Str::uuid(),
            'confirmed' => true,
            'active' => true,
        ]);

        if (config('auth.users.default_role')) {
            $user->roles()->attach(Role::firstOrCreate(['name' => config('auth.users.default_role')]));
        }

        return $user;
    }

    /**
     * Redirect user to provider
     *
     * @return mixed
     */
    public function redirect($provider)
    {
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

    /**
     * Social login
     */
    public function login($provider)
    {
        $socialite = Socialite::driver($provider);

        /** @var \Laravel\Socialite\One\User|\Laravel\Socialite\Two\User $socialUser */
        $socialUser = $socialite->user();

        $account = SocialAccount::whereProvider($provider)
            ->whereProviderId($socialUser->getId())
            ->first();

        // User email may not provided.
        $email = $socialUser->getEmail() ?: $socialUser->getId().'@'.$provider.'.com';

        $user = $account?->user;
        $existing = $user ?? User::whereEmail($email)->first();

        // Matching an address is no proof of owning the account behind it,
        // unless the provider has verified that address.
        if (! $user && $existing && ! $this->hasVerifiedEmail($provider, $socialUser)) {
            return redirect(route('login'))->withErrors([app(LoginController::class)->username() => __('auth.social_link')]);
        }

        // Refused users are turned away before anything is linked or changed.
        if ($existing && ($refusal = $existing->signInRefusal())) {
            return redirect(route('login'))->withErrors([app(LoginController::class)->username() => $refusal]);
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

            $user = $existing ?? $this->create(['name' => $socialUser->getName(), 'email' => $email]);

            $account->user()->associate($user);
            $account->save();
        }

        // disable login with social auth form admin
        if (config('auth.socialite.except_roles') && $user->hasRoles(config('auth.socialite.except_roles'))) {
            return redirect(route('login'))->withErrors([app(LoginController::class)->username() => __('auth.social')]);
        }

        session([config('auth.socialite.session_name') => $provider]);

        // fire social login event
        event(new SocialLogin($user, $provider, $socialite));

        $this->guard()->login($user);

        return $this->sendLoginResponse();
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

    /**
     * Send the response after the user was social authenticated.
     *
     * @return Response
     */
    protected function sendLoginResponse()
    {
        return $this->socialAuthenticated($this->guard()->user())
            ?: redirect()->intended($this->redirectPath());
    }

    /**
     * The user has been authenticated by social.
     *
     * @param  mixed  $user
     * @return mixed
     */
    protected function socialAuthenticated($user) {}
}
