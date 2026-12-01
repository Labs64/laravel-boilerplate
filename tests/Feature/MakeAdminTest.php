<?php

namespace Tests\Feature;

use App\Models\Auth\Role\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class MakeAdminTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    public function test_an_existing_user_becomes_an_administrator(): void
    {
        $user = $this->createUser();

        $this->artisan('app:make-admin', ['email' => $user->email])->assertSuccessful();

        $this->assertTrue($user->fresh()->hasRole('administrator'));
    }

    public function test_running_it_twice_is_harmless(): void
    {
        $user = $this->createUser();
        $this->artisan('app:make-admin', ['email' => $user->email])->assertSuccessful();
        $this->artisan('app:make-admin', ['email' => $user->email])->assertSuccessful();

        $this->assertSame(1, $user->fresh()->roles()->where('name', 'administrator')->count());
        $this->assertSame(1, Role::whereName('administrator')->count());
    }

    public function test_an_unknown_address_fails(): void
    {
        $this->artisan('app:make-admin', ['email' => 'nobody@example.com'])->assertFailed();

        $this->assertSame(0, Role::whereName('administrator')->count());
    }
}
