<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MigrationsTest extends TestCase
{
    public function test_every_migration_can_be_rolled_back_and_run_again(): void
    {
        $tables = ['users', 'roles', 'users_roles', 'social_accounts', 'password_resets', 'protection_validations', 'protection_shop_tokens'];

        $this->artisan('migrate:fresh')->assertSuccessful();

        $this->artisan('migrate:rollback')->assertSuccessful();

        foreach ($tables as $table) {
            $this->assertFalse(Schema::hasTable($table), "{$table} is still there");
        }

        $this->artisan('migrate')->assertSuccessful();

        foreach ($tables as $table) {
            $this->assertTrue(Schema::hasTable($table), "{$table} is missing");
        }
    }
}
