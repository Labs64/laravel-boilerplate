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

        // Three roles to try access with: administrators have every permission anyway, a manager
        // runs the day to day (users, announcements, the dashboard and the activity log, but not
        // roles or logs), and the default role opens the areas of the application.
        $roles = [
            ['name' => 'administrator', 'description' => 'Every permission, always.', 'permissions' => null],
            ['name' => 'manager', 'description' => 'Looks after users and announcements; cannot change roles or read the logs.', 'permissions' => json_encode(['admin.access', 'users.manage', 'announcements.view', 'announcements.manage', 'activity.view'])],
            ['name' => 'authenticated', 'description' => 'Everyone who signs in: the areas of the application.', 'permissions' => json_encode(config('permissions.areas'))],
        ];

        DB::table('roles')->insert($roles);

        $this->enableForeignKeys();
    }
}
