<?php

namespace App\Support;

use App\Models\Auth\User\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use NetLicensing\NetLicensingService;
use NetLicensing\RestException;
use Throwable;

/**
 * A user's membership, for the pages that show it: whether their plan is valid,
 * as NetLicensing validates it, when it ends, a link to buy or extend it in the
 * NetLicensing Shop, and the plans. Nothing here grants access: the protection
 * middleware and @protection do that, and fail closed.
 */
class Membership
{
    /**
     * The state of the membership. "valid" is null when NetLicensing could not
     * be asked; the pages then say so instead of failing.
     *
     * "pricing" is the user's Pricing Table plan and its features, when that module is configured.
     *
     * @return array{required: bool, valid: ?bool, expires: ?string, daysLeft: ?int, pricing: ?array{plan: ?string, features: array<string, bool|int>}}
     */
    public function status(User $user): array
    {
        if (! config('protection.enabled') || $user->hasRoles((array) config('protection.except_roles'))) {
            return ['required' => false, 'valid' => true, 'expires' => null, 'daysLeft' => null, 'pricing' => null];
        }

        try {
            $validation = protection_validate($user);
        } catch (Throwable $e) {
            report($e);

            return ['required' => true, 'valid' => null, 'expires' => null, 'daysLeft' => null, 'pricing' => null];
        }

        $module = config('protection.membership.product_module_number');
        $expires = $validation->getValidationResult($module)['expires'] ?? null;
        $pricingModule = config('protection.pricing.product_module_number');

        return [
            'required' => true,
            'valid' => $validation->isValid($module),
            'expires' => $expires,
            'daysLeft' => $expires ? (int) ceil(now()->diffInDays(Carbon::parse($expires), false)) : null,
            'pricing' => filled($pricingModule) && $validation->isValid($pricingModule)
                ? ['plan' => $validation->planName($pricingModule), 'features' => $validation->features($pricingModule)]
                : null,
        ];
    }

    /**
     * A link to the NetLicensing Shop, where the user buys or extends a plan, or
     * null when no link can be created. The shop returns to $returnPath, through
     * the route that forgets the stored validation, so that the new plan counts
     * at once. A path, because NetLicensing refuses a return address with
     * "localhost" anywhere in it.
     */
    public function shopUrl(User $user, string $returnPath): ?string
    {
        // Signed, so that only this link clears the stored answer; no expiry, since a purchase takes its time.
        $success = URL::signedRoute('protection.membership.clear_validation_cache', ['dest' => $returnPath]);

        try {
            return protection_shop_token($user, $success, url($returnPath))->shop_url;
        } catch (Throwable $e) {
            // Not a licence check: without a link the page says that the shop is unavailable.
            report($e);

            return null;
        }
    }

    /**
     * The plans: the ones written in the configuration, or else those of the
     * product module. When NetLicensing does not let this key read them the page
     * says so and works without. The answer is kept for a while.
     *
     * @return array{plans: list<array<string, mixed>>, plansNote: ?string}
     */
    public function plans(): array
    {
        if ($configured = config('protection.plans')) {
            return ['plans' => $configured, 'plansNote' => null];
        }

        return Cache::remember('protection.plans', now()->addMinutes(10), function () {
            try {
                return ['plans' => app('netlicensing')->plans(), 'plansNote' => null];
            } catch (Throwable $e) {
                $forbidden = $e instanceof RestException && $this->lastStatus() === 403;

                if (! $forbidden) {
                    report($e);
                }

                return ['plans' => [], 'plansNote' => __($forbidden ? 'views.membership.plans.forbidden' : 'views.membership.plans.unavailable')];
            }
        });
    }

    /** The status of the last answer of NetLicensing, when it is known. */
    private function lastStatus(): ?int
    {
        try {
            return NetLicensingService::getInstance()->lastCurlInfo()->httpStatusCode ?? null;
        } catch (Throwable) {
            return null;
        }
    }
}
