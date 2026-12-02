<?php

namespace App\Helpers\Protection;

use App\Models\Auth\User\User;
use App\Models\Protection\ProtectionShopToken;
use App\Models\Protection\ProtectionValidation;

/**
 * What the application asks of licensing: whether a user is licensed, and the
 * link to the shop. NetLicensing answers it; so does the offline driver
 * (FakeLicensing) for development and tests. app('netlicensing') is the one in use.
 */
interface Licensing
{
    /** The answer for the user: the stored one until it expires, or a fresh one when asked. */
    public function validate(User $user, bool $fresh = false): ProtectionValidation;

    /**
     * The plans on offer: name, price, currency and, when there is one, a description.
     * Fails with the service's error when it does not let this key read them.
     *
     * @return list<array{name: string, price: float|int|null, currency: string|null, description?: string}>
     */
    public function plans(): array;

    public function createShopToken(User $user, ?string $successUrl = null, ?string $cancelUrl = null, ?string $successUrlTitle = null, ?string $cancelUrlTitle = null): ProtectionShopToken;
}
