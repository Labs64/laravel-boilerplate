<?php

namespace App\Helpers\Protection;

use App\Models\Auth\User\User;

/**
 * What the application asks of licensing: whether a user is licensed, and the
 * link to the shop. NetLicensing answers it; so does the offline driver
 * (FakeLicensing) for development and tests. app('netlicensing') is the one in use.
 */
interface Licensing
{
    /** The answer for the user: the stored one until it expires, or a fresh one when asked. */
    public function validate(User $user, bool $fresh = false);

    public function createShopToken(User $user, $successUrl = null, $cancelUrl = null, $successUrlTitle = null, $cancelUrlTitle = null);
}
