<?php

namespace Tests\Feature;

use App\Models\Auth\User\User;
use App\Rules\Recaptcha;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RecaptchaTest extends TestCase
{
    use RefreshDatabase;

    private array $form = [
        'name' => 'New Person',
        'email' => 'new@example.com',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
        'g-recaptcha-response' => 'browser-token',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        config(['auth.captcha.registration' => true, 'captcha.siteKey' => 'site-key', 'captcha.secretKey' => 'secret-key']);
        Notification::fake();
        Http::preventStrayRequests();
    }

    public function test_the_register_page_loads_the_invisible_widget(): void
    {
        $this->get('/register')
            ->assertSee('https://www.google.com/recaptcha/api.js', false)
            ->assertSee('data-sitekey="site-key"', false);
    }

    public function test_a_verified_token_registers_the_user(): void
    {
        Http::fake([Recaptcha::VERIFY_URL => Http::response(['success' => true])]);

        $this->post('/register', $this->form)->assertSessionHasNoErrors();

        $this->assertSame(1, User::count());
        Http::assertSent(fn ($request) => $request['secret'] === 'secret-key' && $request['response'] === 'browser-token');
    }

    public function test_a_rejected_token_blocks_registration(): void
    {
        Http::fake([Recaptcha::VERIFY_URL => Http::response(['success' => false])]);

        $this->post('/register', $this->form)->assertSessionHasErrors('g-recaptcha-response');

        $this->assertSame(0, User::count());
    }
}
