<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The members area now asks for a permission as well as a valid plan. The
 * users of the default role keep it, as on a new installation; administrators
 * can untick it under Permissions.
 */
return new class extends Migration
{
    private const PERMISSION = 'members.view';

    public function up(): void
    {
        $this->change(fn (array $permissions) => array_values(array_unique([...$permissions, self::PERMISSION])));
    }

    public function down(): void
    {
        $this->change(fn (array $permissions) => array_values(array_diff($permissions, [self::PERMISSION])));
    }

    private function change(callable $change): void
    {
        $role = DB::table('roles')->where('name', config('auth.users.default_role'))->first();

        if (! $role) {
            return;
        }

        $permissions = $change((array) json_decode((string) $role->permissions, true));

        DB::table('roles')->where('id', $role->id)->update(['permissions' => json_encode($permissions)]);
    }
};
