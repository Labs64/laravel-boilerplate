<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SessionTableMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_installation_that_already_has_a_sessions_table_upgrades(): void
    {
        $migration = require database_path('migrations/2026_12_01_000000_create_sessions_table.php');

        $migration->up();

        $this->assertTrue(Schema::hasTable('sessions'));
    }
}
