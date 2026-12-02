<?php

namespace App\Console\Commands;

use App\Models\Auth\Role\Role;
use App\Models\Auth\User\User;
use Illuminate\Console\Command;

class MakeAdmin extends Command
{
    protected $signature = 'app:make-admin {email}';

    protected $description = 'Give an existing user the administrator role';

    public function handle(): int
    {
        $user = User::whereEmailIs($this->argument('email'))->first();

        if (! $user) {
            $this->components->error("No user with the address {$this->argument('email')}.");

            return self::FAILURE;
        }

        if ($user->hasRole('administrator')) {
            $this->components->info("{$user->email} is already an administrator.");

            return self::SUCCESS;
        }

        $user->roles()->attach(Role::firstOrCreate(['name' => 'administrator']));

        $this->components->info("{$user->email} is now an administrator.");

        return self::SUCCESS;
    }
}
