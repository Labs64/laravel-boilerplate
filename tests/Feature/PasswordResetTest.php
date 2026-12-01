<?php

namespace Tests\Feature;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    public function test_request_and_reset_pages_render(): void
    {
        $this->get('/password/reset')->assertOk()->assertSee('name="email"', false);
        $this->get('/password/reset/some-token')->assertOk()->assertSee('value="some-token"', false);
    }

    public function test_a_reset_link_can_be_requested_and_used(): void
    {
        Notification::fake();
        $user = $this->createUser();

        $this->post('/password/email', ['email' => $user->email])->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
            $this->post('/password/reset', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'brand-new-password',
                'password_confirmation' => 'brand-new-password',
            ])->assertRedirect('/')->assertSessionHasNoErrors();

            return true;
        });

        $this->assertTrue(Hash::check('brand-new-password', $user->fresh()->password));
    }

    public function test_the_answer_does_not_reveal_whether_an_account_exists(): void
    {
        Notification::fake();
        $user = $this->createUser();

        $known = $this->post('/password/email', ['email' => $user->email]);
        $knownStatus = session('status');
        $unknown = $this->post('/password/email', ['email' => 'nobody@example.com']);

        $unknown->assertSessionHasNoErrors();
        $this->assertSame($knownStatus, session('status'));
        $this->assertSame($known->status(), $unknown->status());
        Notification::assertCount(1);
    }
}
