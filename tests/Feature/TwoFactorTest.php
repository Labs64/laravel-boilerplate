<?php

namespace Tests\Feature;

use App\Models\Auth\User\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    private function signIn(User $user)
    {
        return $this->post('/login', ['email' => $user->email, 'password' => 'secret-password']);
    }

    /** A request after the password was confirmed, which changing two-factor authentication needs. */
    private function withConfirmedPassword(): static
    {
        return $this->withSession(['auth.password_confirmed_at' => time()]);
    }

    public function test_a_user_turns_on_two_factor_authentication_and_confirms_it_with_a_code(): void
    {
        $user = $this->createUser();
        $this->actingAs($user)->withConfirmedPassword();

        $this->post('/user/two-factor-authentication')->assertRedirect();
        $user = $user->fresh();
        $this->assertNotNull($user->two_factor_secret);
        $this->assertFalse($user->hasEnabledTwoFactorAuthentication());

        $this->post('/user/confirmed-two-factor-authentication', ['code' => '000000'])
            ->assertSessionHasErrorsIn('confirmTwoFactorAuthentication', 'code');

        $this->post('/user/confirmed-two-factor-authentication', ['code' => $this->codeFor(decrypt($user->two_factor_secret))])
            ->assertSessionHasNoErrors();

        $this->assertTrue($user->fresh()->hasEnabledTwoFactorAuthentication());
        $this->assertCount(8, $user->fresh()->recoveryCodes());
    }

    public function test_changing_two_factor_authentication_asks_for_the_password_first(): void
    {
        $this->actingAs($this->createUser());

        $this->post('/user/two-factor-authentication')->assertRedirect(route('password.confirm'));
        $this->get('/user/confirm-password')->assertOk()->assertSee('name="password"', false);
    }

    public function test_a_user_turns_two_factor_authentication_off(): void
    {
        $user = $this->createUser();
        $this->enableTwoFactor($user);

        $this->actingAs($user)->withConfirmedPassword()->delete('/user/two-factor-authentication');

        $this->assertFalse($user->fresh()->hasEnabledTwoFactorAuthentication());
        $this->assertNull($user->fresh()->two_factor_secret);
    }

    public function test_the_password_then_the_code_sign_a_user_in(): void
    {
        $user = $this->createUser();
        $secret = $this->enableTwoFactor($user);

        $this->signIn($user)->assertRedirect(route('two-factor.login'));
        $this->assertGuest();

        $this->get(route('two-factor.login'))->assertOk()->assertSee('name="code"', false);

        $this->post(route('two-factor.login.store'), ['code' => $this->codeFor($secret)])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login);
    }

    public function test_a_wrong_code_does_not_sign_in(): void
    {
        $user = $this->createUser();
        $this->enableTwoFactor($user);
        $this->signIn($user);

        $this->post(route('two-factor.login.store'), ['code' => '000000'])->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_a_recovery_code_works_once(): void
    {
        $user = $this->createUser();
        $this->enableTwoFactor($user, ['recovery-code-1', 'recovery-code-2']);

        $this->signIn($user);
        $this->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1'])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotContains('recovery-code-1', $user->fresh()->recoveryCodes());

        auth()->logout();
        $this->signIn($user);
        $this->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1'])->assertSessionHasErrors('recovery_code');
        $this->assertGuest();
    }

    public function test_codes_are_limited_to_five_attempts_a_minute(): void
    {
        $user = $this->createUser();
        $this->enableTwoFactor($user);
        $this->signIn($user);

        foreach (range(1, 5) as $attempt) {
            $this->post(route('two-factor.login.store'), ['code' => '000000'])->assertSessionHasErrors('code');
        }

        $this->post(route('two-factor.login.store'), ['code' => '000000'])->assertStatus(429);
    }

    public function test_a_deactivated_user_is_refused_at_the_password_step_even_with_two_factor(): void
    {
        $user = $this->createUser(['active' => false]);
        $this->enableTwoFactor($user);

        $this->from('/login')->signIn($user)
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => __('auth.active')]);

        $this->assertGuest();
    }

    public function test_a_user_suspended_after_the_password_step_is_refused_at_the_code_step(): void
    {
        $user = $this->createUser();
        $secret = $this->enableTwoFactor($user);
        $this->signIn($user)->assertRedirect(route('two-factor.login'));

        $user->update(['active' => false]);

        $this->post(route('two-factor.login.store'), ['code' => $this->codeFor($secret)])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => __('auth.active')]);

        $this->assertGuest();
        $this->assertNull(session('login.id'));
    }

    public function test_a_password_reset_link_does_not_replace_the_code(): void
    {
        $user = $this->createUser();
        $this->enableTwoFactor($user);

        $this->post('/password/reset', [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
        ])->assertRedirect(route('login'))->assertSessionHasErrors(['email' => __('auth.reset_needs_code')]);

        $this->assertGuest();
        $this->assertTrue(Hash::check('brand-new-password', $user->fresh()->password));
    }

    private function signInWithGithub(User $user)
    {
        $profile = new \Laravel\Socialite\Two\User;
        $profile->id = '12345';
        $profile->name = $user->name;
        $profile->email = $user->email;
        $profile->token = 'token';

        $driver = Mockery::mock();
        $driver->shouldReceive('user')->andReturn($profile);
        config(['services.github.client_id' => 'id', 'services.github.client_secret' => 'secret']);
        Socialite::shouldReceive('driver')->with('github')->andReturn($driver);

        return $this->get('/social/login/github');
    }

    public function test_a_social_login_asks_for_the_code_of_a_user_with_two_factor_authentication(): void
    {
        $user = $this->createUser();
        $secret = $this->enableTwoFactor($user);

        $this->signInWithGithub($user)->assertRedirect(route('two-factor.login'));
        $this->assertGuest();

        $this->post(route('two-factor.login.store'), ['code' => $this->codeFor($secret)])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_a_social_login_without_two_factor_authentication_signs_in_as_before(): void
    {
        $user = $this->createUser();

        $this->signInWithGithub($user)->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_the_secret_and_recovery_codes_are_never_shown(): void
    {
        $user = $this->createUser();
        $this->enableTwoFactor($user);

        $this->assertArrayNotHasKey('two_factor_secret', $user->fresh()->toArray());
        $this->assertArrayNotHasKey('two_factor_recovery_codes', $user->fresh()->toArray());
    }

    public function test_administrators_can_be_required_to_use_a_second_factor(): void
    {
        config(['auth.two_factor.require_for_administrators' => true]);
        $admin = $this->createAdmin();

        $this->actingAs($admin)->get('/admin')
            ->assertRedirect(route('account'))
            ->assertSessionHas('flash_warning', __('auth.two_factor_required'));

        $this->enableTwoFactor($admin);

        $this->get('/admin')->assertOk();
    }

    public function test_a_passkey_satisfies_the_requirement_only_for_a_session_that_used_it(): void
    {
        config(['auth.two_factor.require_for_administrators' => true]);
        $admin = $this->createAdmin();
        $admin->passkeys()->create(['name' => 'Laptop', 'credential_id' => 'abc', 'credential' => ['id' => 'abc']]);

        // Signed in with the password alone, the passkey proves nothing.
        $this->actingAs($admin)->get('/admin')->assertRedirect(route('account'));

        $this->withSession(['auth.signed_in_with_passkey' => true])->get('/admin')->assertOk();
    }

    public function test_the_session_remembers_whether_the_passkey_signed_the_user_in(): void
    {
        $user = $this->createUser();

        $this->post('/login', ['email' => $user->email, 'password' => 'secret-password']);
        $this->assertFalse(session('auth.signed_in_with_passkey'));

        auth()->logout();
        $request = Request::create('/passkeys/login', 'POST');
        $request->setRouteResolver(fn () => Route::getRoutes()->match($request));
        $this->app->instance('request', $request);

        event(new Login('web', $user, false));

        $this->assertTrue(session('auth.signed_in_with_passkey'));
    }

    public function test_the_requirement_is_off_by_default_and_never_applies_to_other_users(): void
    {
        $this->assertFalse(config('auth.two_factor.require_for_administrators'));

        $this->actingAs($this->createAdmin())->get('/admin')->assertOk();

        config(['auth.two_factor.require_for_administrators' => true]);
        $this->actingAs($this->createUser())->get('/admin')->assertForbidden();
    }
}
