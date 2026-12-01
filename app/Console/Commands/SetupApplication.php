<?php

namespace App\Console\Commands;

use App\Models\Auth\User\User;
use Illuminate\Console\Command;

class SetupApplication extends Command
{
    protected $signature = 'app:setup';

    protected $description = 'Prepare a development installation without overwriting existing data';

    public function handle(): int
    {
        if (! config('app.key')) {
            $this->call('key:generate', ['--force' => true]);
        }

        if ($this->call('migrate', ['--force' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }

        if ($this->laravel->environment('production')) {
            // The sample accounts have public passwords.
            $this->components->warn('Production: no sample accounts were created.');
        } elseif (User::withTrashed()->doesntExist()) {
            // The seeders truncate the user tables, so only run them on an empty database.
            $this->call('db:seed', ['--force' => true]);
        }

        return self::SUCCESS;
    }
}
