<?php

namespace Database\Seeders\Auth;

use App\Models\Auth\Role\Role;
use App\Models\Auth\User\User;
use Database\Traits\DisableForeignKeys;
use Database\Traits\TruncateTable;
use Illuminate\Database\Seeder;

class UsersRolesSeeder extends Seeder
{
    use DisableForeignKeys, TruncateTable;

    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $this->disableForeignKeys();
        $this->truncate('users_roles');

        $data = [
            'admin.laravel@local.local' => ['administrator', 'authenticated'],
            'manager.laravel@local.local' => ['manager', 'authenticated'],
            'demo.laravel@local.local' => 'authenticated',
        ];

        foreach ($data as $email => $role) {
            /** @var User|null $user */
            $user = User::whereEmailIs($email)->first();

            if (! $user) {
                continue;
            }

            $role = ! is_array($role) ? [$role] : $role;

            $roles = Role::whereIn('name', $role)->get();

            $user->roles()->attach($roles);
        }

        $this->enableForeignKeys();
    }
}
