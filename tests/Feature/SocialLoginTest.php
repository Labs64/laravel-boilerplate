<?php

namespace Tests\Feature;

use App\Models\Auth\User\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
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

        Socialite::shouldReceive('driver')->with($provider)->andReturn($driver);
    }

    public function test_first_social_login_creates_a_confirmed_user(): void
    {
        $this->fakeProviderUser('social@example.com');

        $this->get('/social/login/facebook')->assertRedirect('/');

        $user = User::whereEmail('social@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue((bool) $user->confirmed);
        $this->assertDatabaseHas('social_accounts', ['user_id' => $user->id, 'provider' => 'facebook', 'provider_id' => '12345']);
    }

    public function test_returning_social_user_is_not_duplicated(): void
    {
        $this->fakeProviderUser('social@example.com');

        $this->get('/social/login/facebook');
        auth()->logout();
        $this->get('/social/login/facebook');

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

        $this->get('/social/login/'.$provider)->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('social_accounts', ['user_id' => $user->id, 'provider' => $provider]);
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

    public function test_an_account_that_is_already_linked_can_still_be_used(): void
    {
        $user = $this->createUser();
        $user->providers()->create(['provider' => 'facebook', 'provider_id' => '12345', 'token' => 'old']);
        $this->fakeProviderUser($user->email);

        $this->get('/social/login/facebook')->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
    }
}
