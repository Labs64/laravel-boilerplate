<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    public function test_login_page_renders(): void
    {
        $this->get('/login')->assertOk()->assertSee('name="password"', false)->assertSee('name="_token"', false);
    }

    public function test_administrator_lands_on_the_dashboard_whatever_page_was_asked_for(): void
    {
        $admin = $this->createAdmin();

        $this->get('/admin/users')->assertRedirect(route('login'));
        $this->post('/login', ['email' => $admin->email, 'password' => 'secret-password'])->assertRedirect(route('admin.dashboard'));
    }

    public function test_user_can_log_in_and_the_login_time_is_stored(): void
    {
        $user = $this->createUser();

        $this->post('/login', ['email' => $user->email, 'password' => 'secret-password'])->assertRedirect(route('protection.membership'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login);
    }

    public function test_wrong_password_is_rejected(): void
    {
        $user = $this->createUser();

        $this->from('/login')
            ->post('/login', ['email' => $user->email, 'password' => 'nope'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => __('auth.failed')]);

        $this->assertGuest();
    }

    public function test_unconfirmed_user_cannot_log_in(): void
    {
        $user = $this->createUser(['confirmed' => false]);

        $this->from('/login')
            ->post('/login', ['email' => $user->email, 'password' => 'secret-password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_suspended_user_cannot_log_in(): void
    {
        $user = $this->createUser(['active' => false]);

        $this->from('/login')
            ->post('/login', ['email' => $user->email, 'password' => 'secret-password'])
            ->assertSessionHasErrors(['email' => __('auth.active')]);

        $this->assertGuest();
    }

    public function test_deleted_user_cannot_log_in(): void
    {
        $user = $this->createUser();
        $user->delete();

        $this->post('/login', ['email' => $user->email, 'password' => 'secret-password']);

        $this->assertGuest();
    }

    public function test_user_can_log_out(): void
    {
        $this->actingAs($this->createUser())->post('/logout')->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_a_plain_link_cannot_log_a_user_out(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)->get('/logout')->assertStatus(405);

        $this->assertAuthenticatedAs($user);
    }

    public function test_logged_in_users_are_sent_away_from_the_login_page(): void
    {
        $this->actingAs($this->createUser())->get('/login')->assertRedirect('/');
    }
}
