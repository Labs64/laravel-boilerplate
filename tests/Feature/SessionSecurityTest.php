<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class SessionSecurityTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    public function test_changing_the_password_ends_the_sessions_that_are_open(): void
    {
        $user = $this->createUser();

        $this->post('/login', ['email' => $user->email, 'password' => 'secret-password'])->assertRedirect(route('protection.membership'));
        $this->get('/')->assertOk();

        // The password changes somewhere else, for example in the admin area.
        $user->password = bcrypt('another-password');
        $user->save();

        // A request from another device resolves the guard again.
        $this->app['auth']->forgetGuards();

        $this->get('/admin')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_changing_the_password_ends_access_to_the_log_data(): void
    {
        $admin = $this->createAdmin();
        $headers = ['Referer' => config('app.url')];

        $this->post('/login', ['email' => $admin->email, 'password' => 'secret-password'])->assertRedirect(route('admin.dashboard'));
        $this->getJson('/admin/log-viewer/api/folders', $headers)->assertOk();

        $admin->password = bcrypt('another-password');
        $admin->save();
        $this->app['auth']->forgetGuards();

        $this->getJson('/admin/log-viewer/api/folders', $headers)->assertUnauthorized();
    }

    public function test_an_administrator_who_changes_their_own_password_stays_signed_in(): void
    {
        $admin = $this->createAdmin();

        $this->post('/login', ['email' => $admin->email, 'password' => 'secret-password'])->assertRedirect(route('admin.dashboard'));

        $this->put("/admin/users/{$admin->id}", [
            'name' => $admin->name,
            'email' => $admin->email,
            'password' => 'another-password',
            'password_confirmation' => 'another-password',
        ])->assertSessionHasNoErrors();
        $this->app['auth']->forgetGuards();

        $this->get('/admin')->assertOk();
    }

    public function test_a_password_change_cycles_the_remember_token(): void
    {
        $user = $this->createUser();
        $before = $user->remember_token;

        $user->password = bcrypt('another-password');
        $user->save();

        $this->assertNotSame($before, $user->fresh()->remember_token);
    }
}
