<?php

namespace Tests\Feature;

use App\Models\Auth\User\User;
use App\Notifications\Auth\ConfirmEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    private array $form = [
        'name' => 'New Person',
        'email' => 'new@example.com',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
    ];

    public function test_registration_page_renders(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('name="password_confirmation"', false)
            ->assertSee(__('views.password.rule'));
    }

    public function test_registration_creates_an_unconfirmed_user_and_sends_the_confirmation_mail(): void
    {
        Notification::fake();

        $this->post('/register', $this->form)->assertRedirect(route('login'));

        $user = User::whereEmail('new@example.com')->firstOrFail();
        $this->assertGuest();
        $this->assertFalse((bool) $user->confirmed);
        $this->assertTrue((bool) $user->hasRole('authenticated'));
        Notification::assertSentTo($user, ConfirmEmail::class);
    }

    public function test_confirmation_mail_links_to_the_confirmation_route(): void
    {
        $user = $this->createUser(['confirmed' => false]);

        $mail = (new ConfirmEmail)->toMail($user);

        $this->assertSame(route('confirm', [$user->confirmation_code]), $mail->actionUrl);
    }

    public function test_registration_validates_input(): void
    {
        $this->createUser(['email' => 'new@example.com']);

        $this->post('/register', array_merge($this->form, ['password' => 'a', 'password_confirmation' => 'b']))
            ->assertSessionHasErrors(['email', 'password']);
    }

    public function test_every_field_shows_its_own_error_and_points_to_it(): void
    {
        $this->createUser(['email' => 'new@example.com']);

        $page = $this->from('/register')->followingRedirects()
            ->post('/register', array_merge($this->form, ['password' => 'secret-password', 'password_confirmation' => 'other-password']));

        $page->assertSee('id="email-error"', false)
            ->assertSee('id="password-error"', false)
            ->assertSee(__('validation.confirmed', ['attribute' => 'password']))
            ->assertSee('aria-describedby="password-help password-error"', false)
            ->assertSee('aria-invalid="true"', false);
    }

    public function test_an_account_is_unconfirmed_unless_its_creator_says_otherwise(): void
    {
        $id = DB::table('users')->insertGetId(['name' => 'Quiet', 'email' => 'quiet@example.com', 'password' => 'x']);

        $this->assertFalse((bool) User::findOrFail($id)->confirmed);
    }

    public function test_passwords_need_eight_characters(): void
    {
        $this->post('/register', array_merge($this->form, ['password' => 'seven77', 'password_confirmation' => 'seven77']))
            ->assertSessionHasErrors('password');

        $this->assertSame(0, User::count());
    }

    public function test_confirmation_link_confirms_and_logs_in(): void
    {
        $user = $this->createUser(['confirmed' => false]);

        $this->get('/confirm/'.$user->confirmation_code)->assertRedirect(route('home'));

        $this->assertTrue((bool) $user->fresh()->confirmed);
        $this->assertAuthenticatedAs($user);
    }

    public function test_unknown_confirmation_code_is_not_found(): void
    {
        $this->get('/confirm/00000000-0000-0000-0000-000000000000')->assertNotFound();
    }

    public function test_confirmation_mail_can_be_requested_again(): void
    {
        Notification::fake();
        $user = $this->createUser(['confirmed' => false]);

        $this->from('/login')->get('/confirm/resend/'.$user->email)->assertRedirect('/login');

        Notification::assertSentTo($user, ConfirmEmail::class);
        $this->assertNotSame($user->confirmation_code, $user->fresh()->confirmation_code);
    }

    public function test_captcha_is_required_when_enabled(): void
    {
        config(['auth.captcha.registration' => true]);

        $this->post('/register', $this->form)->assertSessionHasErrors('g-recaptcha-response');

        $this->assertSame(0, User::count());
    }
}
