<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\TestCase;

class RateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_is_limited_per_address(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/register')->assertRedirect();
        }

        $this->post('/register')->assertStatus(429);
    }

    public function test_password_reset_requests_are_limited_per_address(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/password/email', ['email' => 'someone@example.com'])->assertRedirect();
        }

        $this->post('/password/email', ['email' => 'someone@example.com'])->assertStatus(429);
    }

    public function test_social_sign_in_attempts_are_limited_per_address(): void
    {
        config([
            'services.github.client_id' => 'id',
            'services.github.client_secret' => 'secret',
        ]);

        $driver = Mockery::mock();
        $driver->shouldReceive('redirect')->andReturn(redirect('https://example.com'));
        Socialite::shouldReceive('driver')->andReturn($driver);

        for ($i = 0; $i < 10; $i++) {
            $this->get('/social/redirect/github')->assertRedirect('https://example.com');
        }

        $this->get('/social/redirect/github')->assertStatus(429);
    }
}
