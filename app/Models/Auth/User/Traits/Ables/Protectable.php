<?php

namespace App\Models\Auth\User\Traits\Ables;

trait Protectable
{
    /** Whether the user is licensed for the module; the except roles always are. */
    /**
     * Whether the user's licence opens a module, or, with a feature, whether their
     * Pricing Table plan includes it.
     */
    public function hasAccess(?string $productModuleNumber, ?string $feature = null): bool
    {
        // skip if user has except roles
        $exceptRoles = config('protection.except_roles');
        if ($exceptRoles && $this->hasRoles($exceptRoles)) {
            return true;
        }

        // Licensing off: nothing that needs a plan is granted, and nobody is asked.
        if (! config('protection.enabled')) {
            return false;
        }

        $validation = app('netlicensing')->validate($this);

        return $feature === null
            ? $validation->isValid($productModuleNumber)
            : $validation->hasFeature($productModuleNumber, $feature);
    }
}
