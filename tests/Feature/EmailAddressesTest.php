<?php

namespace Tests\Feature;

use App\Models\Auth\User\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

/**
 * An address is the same whatever its case. MariaDB and MySQL compare without
 * case anyway; SQLite (these tests) and PostgreSQL do not.
 */
class EmailAddressesTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    private function register(string $email)
    {
        return $this->post('/register', [
            'name' => 'New Person',
            'email' => $email,
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ]);
    }

    /** An account from before addresses were stored in lower case. */
    private function legacyUser(string $email): User
    {
        $user = $this->createUser();
        DB::table('users')->where('id', $user->id)->update(['email' => $email]);

        return $user->fresh();
    }

    public function test_new_addresses_are_stored_in_lower_case(): void
    {
        $this->register('New.Person@Example.COM')->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'new.person@example.com']);
    }

    public function test_an_address_is_taken_whatever_its_case(): void
    {
        $this->createUser(['email' => 'jane@example.com']);
        $this->legacyUser('Old@Example.com');

        $this->register('JANE@example.com')->assertSessionHasErrors('email');
        $this->register('old@example.com')->assertSessionHasErrors('email');

        $this->assertSame(2, User::count());
    }

    public function test_an_administrator_cannot_invite_an_address_that_exists_in_another_case(): void
    {
        $this->createUser(['email' => 'jane@example.com']);

        $this->actingAs($this->createAdmin())
            ->post('/admin/users', ['name' => 'Jane Again', 'email' => 'Jane@Example.com'])
            ->assertSessionHasErrors('email');

        $this->assertSame(0, User::whereName('Jane Again')->count());
    }

    public function test_signing_in_ignores_the_case_of_the_address(): void
    {
        $user = $this->createUser(['email' => 'jane@example.com']);

        $this->post('/login', ['email' => 'Jane@Example.com', 'password' => 'secret-password'])->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user);
    }

    public function test_an_existing_address_in_mixed_case_keeps_working(): void
    {
        Notification::fake();
        $user = $this->legacyUser('Legacy@Example.com');

        $this->post('/login', ['email' => 'legacy@example.com', 'password' => 'secret-password'])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($user);

        auth()->logout();
        $this->post('/password/email', ['email' => 'LEGACY@example.com']);
        Notification::assertSentTo($user, ResetPassword::class);

        $this->artisan('app:make-admin', ['email' => 'legacy@EXAMPLE.com'])->assertSuccessful();
        $this->assertTrue($user->fresh()->hasRole('administrator'));
    }

    public function test_an_existing_address_is_not_rewritten_when_only_its_case_differs(): void
    {
        // It may be the user's licensee number at NetLicensing.
        config(['auth.users.change_email' => true]);
        $user = $this->legacyUser('Legacy@Example.com');

        $this->actingAs($user)->put('/account', ['name' => 'Renamed', 'email' => 'legacy@example.com'])->assertSessionHasNoErrors();
        $this->actingAs($this->createAdmin())->put("/admin/users/{$user->id}", ['name' => 'Renamed again', 'email' => 'LEGACY@example.com', 'active' => 1, 'confirmed' => 1]);

        $user->refresh();
        $this->assertSame('Renamed again', $user->name);
        $this->assertSame('Legacy@Example.com', $user->email);
        $this->assertTrue((bool) $user->confirmed);
    }
}
