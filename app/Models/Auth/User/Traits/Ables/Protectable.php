<?php

namespace App\Models\Auth\User\Traits\Ables;

trait Protectable
{
    /** Whether the user is licensed for the module; the except roles always are. */
    public function hasAccess(?string $productModuleNumber): bool
    {
        // skip if user has except roles
        $exceptRoles = config('protection.except_roles');
        if ($exceptRoles && $this->hasRoles($exceptRoles)) {
            return true;
        }

        return app('netlicensing')->validate($this)->isValid($productModuleNumber);
    }
}
