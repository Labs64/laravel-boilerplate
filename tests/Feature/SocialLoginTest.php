<?php

namespace Tests\Feature;

use App\Models\Auth\User\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class SocialLoginTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    private function fakeProviderUser(string $email): void
    {
        $profile = new \Laravel\Socialite\Two\User;
        $profile->id = '12345';
        $profile->name = 'Social Person';
        $profile->email = $email;
        $profile->avatar = 'https://example.com/avatar.png';
        $profile->token = 'token';

        $driver = Mockery::mock();
        $driver->shouldReceive('user')->andReturn($profile);

        Socialite::shouldReceive('driver')->with('facebook')->andReturn($driver);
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
        $this->fakeProviderUser($admin->email);

        $this->get('/social/login/facebook')->assertRedirect(route('login'))->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
