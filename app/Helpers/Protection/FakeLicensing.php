<?php

namespace App\Helpers\Protection;

use App\Models\Auth\User\User;
use App\Models\Protection\ProtectionShopToken;
use Carbon\Carbon;
use NetLicensing\RestException;
use RuntimeException;

/**
 * Licensing without network and without an account, for development and
 * tests: NETLICENSING_DRIVER=fake. It answers from protection.fake: "valid",
 * "invalid", "expired" or "error" (what NetLicensing does when it fails), for
 * everybody and for single users. It refuses to run in production, where it
 * would let everybody in.
 */
class FakeLicensing extends NetLicensing
{
    public function __construct()
    {
        if (app()->environment('production')) {
            throw new RuntimeException('The offline licensing driver is for development and tests. Set NETLICENSING_DRIVER=netlicensing in production.');
        }
    }

    protected function requestValidations(User $user): array
    {
        // Addresses contain dots, so the list is read as an array, not by a dotted key.
        // Addresses are compared without case, as everywhere else.
        $users = array_change_key_case((array) config('protection.fake.users'), CASE_LOWER);
        $state = $users[User::normalizeEmail($user->email)] ?? config('protection.fake.default', 'valid');

        if ($state === 'error') {
            throw new RestException('The offline licensing driver answers with an error (NETLICENSING_FAKE_STATE=error).');
        }

        $expires = match ($state) {
            'valid' => Carbon::now()->addYear()->toIso8601String(),
            'expired' => Carbon::now()->subDay()->toIso8601String(),
            default => null,
        };

        $modules = config('protection.fake.modules') ?: array_filter([config('protection.membership.product_module_number')]);

        $validations = array_map(fn (string $module) => array_filter([
            'productModuleNumber' => $module,
            'valid' => $state === 'valid',
            'expires' => $expires,
        ], fn ($value) => $value !== null), array_values($modules));

        $pricing = config('protection.pricing.product_module_number');
        if (filled($pricing) && ! in_array($pricing, $modules, true)) {
            $validations[] = $this->pricingValidation($pricing, $state === 'valid', $expires);
        }

        return [$validations, Carbon::now()->addMinutes((int) config('protection.fake.ttl', 5))];
    }

    /**
     * A Pricing Table answer in NetLicensing's shape: one list per feature, named
     * after it. A whole number in fake.features is a quota; anything else is a feature,
     * included when it reads as true (true, "true", "1", "yes").
     *
     * @return array<string, mixed>
     */
    private function pricingValidation(string $module, bool $valid, ?string $expires): array
    {
        $validation = array_filter([
            'productModuleNumber' => $module,
            'valid' => $valid,
            'expires' => $expires,
            'licensingModel' => 'PricingTable',
            'pricingPlanName' => 'Sample plan',
        ], fn ($value) => $value !== null);

        foreach ((array) config('protection.fake.features') as $feature => $value) {
            $validation[$feature] = [is_int($value)
                ? ['valid' => true, 'type' => 'QUOTA', 'quota' => (string) $value]
                : ['valid' => filter_var($value, FILTER_VALIDATE_BOOLEAN), 'type' => 'FEATURE']];
        }

        return $validation;
    }

    public function plans(): array
    {
        return (array) config('protection.fake.plans');
    }

    public function createShopToken(User $user, ?string $successUrl = null, ?string $cancelUrl = null, ?string $successUrlTitle = null, ?string $cancelUrlTitle = null): ProtectionShopToken
    {
        return new ProtectionShopToken(['shop_url' => config('protection.fake.shop_url') ?: route('protection.membership')]);
    }
}
