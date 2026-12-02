<?php

namespace App\Support;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Database\Eloquent\Builder;

/**
 * Finds users by their address whatever its case, for the sign-in form,
 * password reset and everything else that asks the "users" provider
 * (config/auth.php). See User::scopeWhereEmailIs().
 */
class EmailUserProvider extends EloquentUserProvider
{
    /** @param  array<string, mixed>  $credentials */
    public function retrieveByCredentials(#[\SensitiveParameter] array $credentials)
    {
        if (is_string($credentials['email'] ?? null)) {
            $email = $credentials['email'];
            $credentials['email'] = fn (Builder $query) => $query->whereEmailIs($email);
        }

        return parent::retrieveByCredentials($credentials);
    }
}
