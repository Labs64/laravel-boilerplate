<?php

namespace Tests\Feature;

use App\Models\Auth\User\User;
use App\Notifications\Auth\ConfirmEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

/**
 * Deactivated and unconfirmed users must not get in, whichever way they try.
 */
class SignInRulesTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    private function signInWithProvider(User $user)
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

    private function resetPassword(User $user)
    {
        return $this->post('/password/reset', [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
        ]);
    }

    public function test_a_deactivated_user_cannot_use_social_login(): void
    {
        $user = $this->createUser(['active' => false]);

        $this->signInWithProvider($user)
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => __('auth.active')]);

        $this->assertGuest();
        $this->assertDatabaseCount('social_accounts', 0);
    }

    public function test_an_unconfirmed_account_cannot_be_entered_with_social_login(): void
    {
        $user = $this->createUser(['confirmed' => false]);

        $this->signInWithProvider($user)->assertRedirect(route('login'))->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseCount('social_accounts', 0);
    }

    public function test_a_confirmation_link_does_not_sign_in_a_deactivated_user(): void
    {
        $user = $this->createUser(['active' => false, 'confirmed' => false]);

        $this->get('/confirm/'.$user->confirmation_code)
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => __('auth.active')]);

        $this->assertGuest();
        $this->assertTrue((bool) $user->fresh()->confirmed);
    }

    public function test_a_used_confirmation_link_does_not_sign_in_again(): void
    {
        $user = $this->createUser(['confirmed' => false]);
        $this->get('/confirm/'.$user->confirmation_code);
        auth()->logout();

        $this->get('/confirm/'.$user->confirmation_code)
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', __('auth.confirmed'));

        $this->assertGuest();
    }

    public function test_a_password_reset_does_not_sign_in_a_deactivated_user(): void
    {
        $user = $this->createUser(['active' => false]);

        $this->resetPassword($user)
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => __('auth.active')]);

        $this->assertGuest();
        // The new password is stored; the account stays closed.
        $this->assertTrue(Hash::check('brand-new-password', $user->fresh()->password));
    }

    public function test_a_password_reset_does_not_sign_in_an_unconfirmed_user(): void
    {
        $user = $this->createUser(['confirmed' => false]);

        $this->resetPassword($user)->assertRedirect(route('login'))->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_confirmation_is_not_required_when_it_is_switched_off(): void
    {
        config(['auth.users.confirm_email' => false]);
        $user = $this->createUser(['confirmed' => false]);

        $this->resetPassword($user)->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
    }

    /** Signs in through the login form and returns the "remember me" cookie. */
    private function signInAndRemember(User $user): array
    {
        $response = $this->post('/login', ['email' => $user->email, 'password' => 'secret-password', 'remember' => 'on']);
        $name = auth()->guard()->getRecallerName();

        return [$name, $response->getCookie($name)->getValue()];
    }

    /** The next request reads the user again, as it would on a real server. */
    private function forgetSignedInUser(): void
    {
        auth()->forgetGuards();
    }

    public function test_deactivating_a_user_ends_their_session(): void
    {
        $user = $this->createUser();
        $this->signInAndRemember($user);
        $this->forgetSignedInUser();
        $this->get(route('home'))->assertOk();
        $this->assertAuthenticated();

        $user->update(['active' => false]);
        $this->forgetSignedInUser();

        $this->get('/')->assertRedirect(route('login'))->assertSessionHasErrors(['email' => __('auth.active')]);
        $this->assertGuest();
    }

    public function test_a_remember_me_cookie_does_not_bring_a_deactivated_user_back(): void
    {
        $user = $this->createUser();
        [$name, $value] = $this->signInAndRemember($user);
        $this->flushSession();
        $this->forgetSignedInUser();
        $user->update(['active' => false]);

        $this->withCookie($name, $value)->get('/')->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_a_deactivated_user_gets_an_error_on_requests_that_expect_data(): void
    {
        $user = $this->createUser(['active' => false]);

        $this->actingAs($user)->getJson('/')->assertUnauthorized();

        $this->assertGuest();
    }

    public function test_a_deactivated_administrator_is_signed_out_of_the_admin_area(): void
    {
        $admin = $this->createAdmin(['active' => false]);

        foreach (['/admin', '/admin/roles'] as $page) {
            $this->actingAs($admin)->get($page)->assertRedirect(route('login'));
            $this->assertGuest();
        }
    }

    public function test_a_deactivated_administrator_gets_no_log_data(): void
    {
        $admin = $this->createAdmin(['active' => false]);

        // The browser sends a referrer, which gives these package routes a session; other clients may not.
        foreach ([['Referer' => url('/admin/log-viewer')], []] as $headers) {
            $this->actingAs($admin)->getJson('/admin/log-viewer/api/folders', $headers)->assertUnauthorized();
            $this->assertGuest();
        }
    }

    public function test_asking_for_a_confirmation_mail_does_not_reveal_whether_an_account_exists(): void
    {
        Notification::fake();
        $pending = $this->createUser(['confirmed' => false]);
        $confirmed = $this->createUser();

        $answers = collect([$pending->email, $confirmed->email, 'nobody@example.com'])->map(function (string $email) {
            $response = $this->from('/login')->get('/confirm/resend/'.$email);
            $answer = [$response->status(), $response->headers->get('Location'), session('status')];
            session()->flush();

            return $answer;
        });

        $this->assertCount(1, $answers->unique());
        $this->assertSame(__('auth.confirm'), $answers->first()[2]);
        // Only an account that still needs confirming gets mail.
        Notification::assertSentTo($pending, ConfirmEmail::class);
        Notification::assertCount(1);
        $this->assertSame($confirmed->confirmation_code, $confirmed->fresh()->confirmation_code);
    }
}
