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
        $this->migration()->up();

        $this->assertTrue(Schema::hasTable('sessions'));
    }

    public function test_rolling_back_keeps_the_sessions_table(): void
    {
        $this->migration()->down();

        // It may have existed before this migration, with people signed in.
        $this->assertTrue(Schema::hasTable('sessions'));
    }

    private function migration(): object
    {
        return require database_path('migrations/2026_12_01_000000_create_sessions_table.php');
    }
}
