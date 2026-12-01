<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class PlaceholderEmailMigrationTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    public function test_made_up_addresses_of_existing_accounts_are_marked(): void
    {
        $madeUp = $this->createUser(['email' => '12345@facebook.com']);
        $madeUp->providers()->create(['provider' => 'facebook', 'provider_id' => '12345', 'token' => 'old']);
        $real = $this->createUser(['email' => 'someone@facebook.com']);
        $real->providers()->create(['provider' => 'facebook', 'provider_id' => '999', 'token' => 'old']);

        $migration = require database_path('migrations/2026_12_01_000001_add_email_is_placeholder_to_users.php');
        $migration->down();
        $this->assertFalse(Schema::hasColumn('users', 'email_is_placeholder'));
        $migration->up();

        $this->assertTrue($madeUp->fresh()->email_is_placeholder);
        $this->assertFalse($real->fresh()->email_is_placeholder);
    }
}
