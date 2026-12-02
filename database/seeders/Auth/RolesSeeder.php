<?php

namespace Database\Seeders\Auth;

use Database\Traits\DisableForeignKeys;
use Database\Traits\TruncateTable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolesSeeder extends Seeder
{
    use DisableForeignKeys, TruncateTable;

    /**
     * Run the database seed.
     *
     * @return void
     */
    public function run()
    {
        $this->disableForeignKeys();
        $this->truncate('roles');

        // The default role opens the areas of the application; administrators have every permission anyway.
        $roles = [
            ['name' => 'administrator', 'permissions' => null],
            ['name' => 'authenticated', 'permissions' => json_encode(config('permissions.areas'))],
        ];

        DB::table('roles')->insert($roles);

        $this->enableForeignKeys();
    }
}
