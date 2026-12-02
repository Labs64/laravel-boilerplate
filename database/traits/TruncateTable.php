<?php

namespace Database\Traits;

use Illuminate\Support\Facades\DB;

/**
 * Class TruncateTable.
 */
trait TruncateTable
{
    /** Empties the table and restarts its ids, on every supported database. */
    protected function truncate(string $table): bool
    {
        switch (DB::getDriverName()) {
            case 'mysql':
            case 'mariadb':
                DB::table($table)->truncate();

                return true;

            case 'pgsql':
                return DB::statement('TRUNCATE TABLE '.$table.' RESTART IDENTITY CASCADE');

            case 'sqlite':
                return DB::statement('DELETE FROM '.$table);
        }

        return false;
    }

    /** @param  list<string>  $tables */
    protected function truncateMultiple(array $tables): void
    {
        foreach ($tables as $table) {
            $this->truncate($table);
        }
    }
}
