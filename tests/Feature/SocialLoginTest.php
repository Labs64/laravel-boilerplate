<?php

namespace Tests\Feature;

use App\Models\Auth\User\User;
use App\Notifications\Auth\ConfirmEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class SocialLoginTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    private function fakeProviderUser(?string $email, string $provider = 'facebook', array $raw = []): void
    {
        $profile = (new \Laravel\Socialite\Two\User)->setRaw($raw);
        $profile->id = '12345';
        $profile->name = 'Social Person';
        $profile->email = $email;
        $profile->avatar = 'https://example.com/avatar.png';
        $profile->token = 'token';

        $driver = Mockery::mock();
        $driver->shouldReceive('user')->andReturn($profile);

        config(["services.{$provider}.client_id" => 'id', "services.{$provider}.client_secret" => 'secret']);

        Socialite::shouldReceive('driver')->with($provider)->andReturn($driver);
    }

    public function test_a_social_login_from_a_provider_that_verifies_the_address_is_confirmed(): void
    {
        $this->fakeProviderUser('social@example.com', 'github');

        $this->get('/social/login/github')->assertRedirect(route('home'));

        $user = User::whereEmail('social@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue((bool) $user->confirmed);
        $this->assertDatabaseHas('social_accounts', ['user_id' => $user->id, 'provider' => 'github', 'provider_id' => '12345']);
    }

    public function test_a_social_sign_up_with_an_unverified_address_must_confirm_its_email(): void
    {
        Notification::fake();
        $this->fakeProviderUser('social@example.com', 'facebook');

        $this->get('/social/login/facebook')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => __('auth.notconfirmed', ['url' => route('confirm.send', ['social@example.com'])])]);

        $user = User::whereEmail('social@example.com')->firstOrFail();
        $this->assertFalse((bool) $user->confirmed);
        $this->assertGuest();
        Notification::assertSentTo($user, ConfirmEmail::class);
    }

    public function test_a_provider_that_sends_no_address_is_not_locked_out(): void
    {
        $this->fakeProviderUser(null, 'facebook');

        $this->get('/social/login/facebook')->assertRedirect(route('home'));

        $user = User::whereEmail('12345@facebook.com')->firstOrFail();
        $this->assertTrue((bool) $user->confirmed);
        $this->assertTrue($user->email_is_placeholder);
        $this->assertAuthenticatedAs($user);
    }

    public function test_returning_social_user_is_not_duplicated(): void
    {
        $this->fakeProviderUser('social@example.com', 'github');

        $this->get('/social/login/github');
        auth()->logout();
        $this->get('/social/login/github');

        $this->assertSame(1, User::count());
        $this->assertDatabaseCount('social_accounts', 1);
    }

    public function test_administrators_cannot_use_social_login(): void
    {
        $admin = $this->createAdmin();
        $this->fakeProviderUser($admin->email, 'github');

        $this->get('/social/login/github')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => __('auth.social')]);

        $this->assertGuest();
    }

    public static function providersThatVerifyAddresses(): array
    {
        return [
            'github' => ['github', []],
            'bitbucket' => ['bitbucket', []],
            'google' => ['google', ['email_verified' => true]],
        ];
    }

    #[DataProvider('providersThatVerifyAddresses')]
    public function test_a_verified_address_is_linked_to_the_existing_account(string $provider, array $raw): void
    {
        $user = $this->createUser();
        $this->fakeProviderUser($user->email, $provider, $raw);

        $this->get('/social/login/'.$provider)->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('social_accounts', ['user_id' => $user->id, 'provider' => $provider]);
    }

    public function test_a_verified_address_finds_the_account_whatever_its_case(): void
    {
        $user = $this->createUser(['email' => 'jane@example.com']);
        $this->fakeProviderUser('Jane@Example.com', 'github');

        $this->get('/social/login/github')->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, User::count());
    }

    public static function addressesThatProveNothing(): array
    {
        return [
            'facebook' => ['facebook', []],
            'linkedin' => ['linkedin', []],
            'twitter' => ['twitter', []],
            'google, not verified' => ['google', ['email_verified' => false]],
            'google, verification unknown' => ['google', []],
        ];
    }

    #[DataProvider('addressesThatProveNothing')]
    public function test_an_unverified_address_does_not_open_an_existing_account(string $provider, array $raw): void
    {
        $user = $this->createUser();
        $this->fakeProviderUser($user->email, $provider, $raw);

        $this->get('/social/login/'.$provider)
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => __('auth.social_link')]);

        $this->assertGuest();
        $this->assertDatabaseCount('social_accounts', 0);
    }

    public function test_a_made_up_address_does_not_open_an_existing_account(): void
    {
        // The application builds this address when the provider sends none.
        $this->createUser(['email' => '12345@github.com']);
        $this->fakeProviderUser(null, 'github');

        $this->get('/social/login/github')->assertSessionHasErrors(['email' => __('auth.social_link')]);

        $this->assertGuest();
    }

    public function test_a_deleted_account_that_was_linked_is_refused(): void
    {
        $user = $this->createUser(['email' => 'social@example.com']);
        $user->providers()->create(['provider' => 'github', 'provider_id' => '12345', 'token' => 'old']);
        $user->delete();
        $this->fakeProviderUser('social@example.com', 'github');

        $this->get('/social/login/github')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => __('auth.deleted')]);

        $this->assertGuest();
        $this->assertSame(1, User::withTrashed()->count());
    }

    public function test_a_social_login_does_not_replace_a_deleted_account(): void
    {
        $this->createUser(['email' => 'social@example.com'])->delete();
        $this->fakeProviderUser('social@example.com', 'github');

        $this->get('/social/login/github')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => __('auth.deleted')]);

        $this->assertGuest();
        $this->assertSame(1, User::withTrashed()->count());
        $this->assertDatabaseCount('social_accounts', 0);
    }

    public function test_only_configured_providers_are_offered_on_the_sign_in_page(): void
    {
        config([
            'services.github.client_id' => 'id',
            'services.github.client_secret' => 'secret',
        ]);

        $this->get('/login')
            ->assertOk()
            ->assertSee(__('views.auth.login.message_0'))
            ->assertSee('GitHub')
            ->assertDontSee('Facebook')
            ->assertDontSee('Twitter');
    }

    public function test_the_sign_in_page_offers_no_providers_when_none_is_configured(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertDontSee(__('views.auth.login.message_0'))
            ->assertDontSee('Facebook');
    }

    public function test_an_unconfigured_provider_is_not_redirected(): void
    {
        $this->get('/social/redirect/github')->assertNotFound();
    }

    public function test_an_unconfigured_provider_is_not_asked_for_a_user(): void
    {
        $this->get('/social/login/github')->assertNotFound();
        $this->assertGuest();
    }

    public function test_a_cancelled_or_failed_provider_answer_returns_to_the_sign_in_page(): void
    {
        config(['services.github.client_id' => 'id', 'services.github.client_secret' => 'secret']);

        $driver = Mockery::mock();
        $driver->shouldReceive('user')->andThrow(new InvalidStateException);
        Socialite::shouldReceive('driver')->with('github')->andReturn($driver);

        $this->get('/social/login/github')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => __('auth.social_failed')]);

        $this->assertGuest();
    }

    public function test_an_account_that_is_already_linked_can_still_be_used(): void
    {
        $user = $this->createUser();
        $user->providers()->create(['provider' => 'facebook', 'provider_id' => '12345', 'token' => 'old']);
        $this->fakeProviderUser($user->email);

        $this->get('/social/login/facebook')->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_the_callback_address_comes_from_app_url_not_from_the_request_host(): void
    {
        config(['services.github.client_id' => 'id', 'services.github.client_secret' => 'secret']);

        $location = $this->get('http://attacker.example.net/social/redirect/github')->headers->get('Location');

        parse_str((string) parse_url((string) $location, PHP_URL_QUERY), $query);
        $this->assertSame(rtrim(config('app.url'), '/').'/social/login/github', $query['redirect_uri'] ?? null);
    }
}
