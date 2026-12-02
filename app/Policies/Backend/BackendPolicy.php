<?php

namespace App\Policies\Backend;

use App\Models\Auth\User\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class BackendPolicy
{
    use HandlesAuthorization;

    /** Administrators may do everything; inactive users nothing; the rest is up to the abilities. */
    public function before(User $user, string $ability): ?bool
    {
        if ($user->hasRole('administrator')) {
            return true;
        }
        if (! $user->active) {
            return false;
        }

        return null;
    }

    /** Whether the user may enter the admin area; each screen then asks for its own permission. */
    public function view(User $user): bool
    {
        return $user->mayEnterAdminArea();
    }
}
