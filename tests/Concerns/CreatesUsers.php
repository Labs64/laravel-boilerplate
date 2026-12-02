<?php

namespace Tests\Concerns;

use App\Models\Auth\Role\Role;
use App\Models\Auth\User\User;
use App\Models\Protection\ProtectionValidation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

trait CreatesUsers
{
    protected function createUser(array $attributes = [], array $roles = ['authenticated']): User
    {
        $user = User::create(array_merge([
            'name' => 'Jane Example',
            'email' => Str::random(10).'@example.com',
            'password' => bcrypt('secret-password'),
            'active' => true,
            'confirmed' => true,
            'confirmation_code' => (string) Str::uuid(),
        ], $attributes));

        foreach ($roles as $name) {
            $role = Role::firstOrNew(['name' => $name]);

            // Like a new installation, the default role opens the areas of the application.
            if (! $role->exists && $name === config('auth.users.default_role')) {
                $role->forceFill(['permissions' => config('permissions.areas')]);
            }

            $role->save();
            $user->roles()->attach($role);
        }

        return $user->fresh();
    }

    /** A user whose only role carries these permissions, like a delegated administrator. */
    protected function createUserWithPermissions(array $permissions): User
    {
        $role = Role::create(['name' => 'delegate-'.Str::random(6)]);
        $role->forceFill(['permissions' => $permissions])->save();

        $user = $this->createUser([], ['authenticated']);
        $user->roles()->attach($role);

        return $user->fresh();
    }

    protected function createAdmin(array $attributes = []): User
    {
        return $this->createUser($attributes, ['administrator', 'authenticated']);
    }

    /**
     * Gives the user confirmed two-factor authentication and returns its secret.
     * A test makes a valid code with codeFor().
     */
    protected function enableTwoFactor(User $user, array $recoveryCodes = ['recovery-code-1', 'recovery-code-2']): string
    {
        $secret = app(Google2FA::class)->generateSecretKey();

        $user->forceFill([
            'two_factor_secret' => encrypt($secret),
            'two_factor_recovery_codes' => encrypt(json_encode($recoveryCodes)),
            'two_factor_confirmed_at' => now(),
        ])->save();

        return $secret;
    }

    protected function codeFor(string $secret): string
    {
        return app(Google2FA::class)->getCurrentOtp($secret);
    }

    /**
     * Answers licence checks from the configuration, with no network and no
     * account (the offline driver): "valid", "invalid", "expired" or "error",
     * for everybody and, by e-mail address, for single users.
     */
    protected function useFakeLicensing(string $state = 'valid', array $users = [], int $ttl = 5): void
    {
        config([
            'protection.driver' => 'fake',
            'protection.membership.product_module_number' => 'MODULE-1',
            'protection.fake.default' => $state,
            'protection.fake.users' => $users,
            'protection.fake.ttl' => $ttl,
        ]);

        app()->forgetInstance('netlicensing');
    }

    /** Stores a cached NetLicensing answer, so no network call is needed. */
    protected function cacheValidation(User $user, bool $valid, ?string $expires = null): void
    {
        config(['protection.membership.product_module_number' => 'MODULE-1']);

        ProtectionValidation::create([
            'user_id' => $user->id,
            'ttl' => Carbon::now()->addHour(),
            'validation_result' => [array_filter([
                'productModuleNumber' => 'MODULE-1',
                'valid' => $valid,
                'expires' => $expires,
            ], fn ($value) => $value !== null)],
        ]);
    }
}
