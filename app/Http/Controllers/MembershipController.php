<?php

namespace App\Http\Controllers;

use App\Models\Auth\User\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;
use NetLicensing\NetLicensingService;
use NetLicensing\RestException;
use Throwable;

class MembershipController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $membership = ['valid' => true, 'shopUrl' => null, 'expires' => null, 'shopRequested' => false];

        if ($user->protectionValidation) {
            $membership['expires'] = $this->expiry($user);
            $successUrl = route('protection.membership.clear_validation_cache', ['dest' => Str::start($request->path(), '/')]);
            $membership['shopUrl'] = $this->shopUrl($user, $successUrl, url()->current());
            $membership['shopRequested'] = true;
        }

        return view('membership', $membership + $this->page($user));
    }

    public function failed(Request $request): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->protectionValidation) {
            return redirect($this->destination($request));
        }

        $successUrl = route('protection.membership.clear_validation_cache', ['dest' => $this->path($this->destination($request))]);

        return view('membership', [
            'valid' => false,
            'expires' => $this->expiry($user),
            'shopUrl' => $this->shopUrl($user, $successUrl, url('/')),
            'shopRequested' => true,
        ] + $this->page($user));
    }

    /** Asks NetLicensing again, even while the stored answer is still current. */
    public function check(Request $request): RedirectResponse
    {
        try {
            protection_validate($request->user(), fresh: true);
        } catch (RestException $e) {
            // The stored answer stays as it was: nothing is granted here.
            report($e);

            return redirect()->back()->withFlashDanger(__('views.membership.page.check_failed'));
        }

        // A licence that is not valid is sent on to the page that says so.
        return redirect()->route('protection.membership');
    }

    public function clearValidationCache(Request $request): RedirectResponse
    {
        $request->user()->protectionValidation?->delete();

        return redirect($this->destination($request));
    }

    /**
     * What the page shows besides the licence: the plans, the days left, and whether the user may check again.
     *
     * @return array{plans: list<array<string, mixed>>, plansNote: ?string, daysLeft: ?int, canCheck: bool}
     */
    private function page(User $user): array
    {
        $expires = $user->protectionValidation ? $this->expiry($user) : null;

        return $this->plans() + [
            'daysLeft' => $expires ? (int) ceil(now()->diffInDays(Carbon::parse($expires), false)) : null,
            'canCheck' => ! $user->hasRoles(config('protection.except_roles')),
        ];
    }

    /**
     * The plans: the ones written in the configuration, or else those of the
     * service. When the service does not let this key read them the page says
     * so and works without. The answer is kept for a while.
     *
     * @return array{plans: list<array<string, mixed>>, plansNote: ?string}
     */
    private function plans(): array
    {
        if ($configured = config('protection.plans')) {
            return ['plans' => $configured, 'plansNote' => null];
        }

        return Cache::remember('protection.plans', now()->addMinutes(10), function () {
            try {
                return ['plans' => app('netlicensing')->plans(), 'plansNote' => null];
            } catch (Throwable $e) {
                // The plans are not a licence check: whatever goes wrong, the page still works.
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

    /** A link to the shop, or null when NetLicensing cannot provide one. The page works without it. */
    private function shopUrl(User $user, string $successUrl, string $cancelUrl): ?string
    {
        try {
            return protection_shop_token($user, $successUrl, $cancelUrl)->shop_url;
        } catch (Throwable $e) {
            // Not a licence check: without a link the page says the shop is unavailable.
            report($e);

            return null;
        }
    }

    private function expiry(User $user): ?string
    {
        $result = $user->protectionValidation->getValidationResult(config('protection.membership.product_module_number'));

        return $result['expires'] ?? null;
    }

    /**
     * The "dest" query parameter, limited to pages of this application.
     */
    /**
     * A destination as a path. The shop's return address must not name this
     * host twice: NetLicensing refuses one with "localhost" anywhere in it.
     */
    private function path(string $destination): string
    {
        return Str::startsWith($destination, url('/')) ? Str::start(Str::after($destination, url('/')), '/') : $destination;
    }

    private function destination(Request $request): string
    {
        $destination = (string) $request->query('dest', '/');
        $isPath = Str::startsWith($destination, '/') && ! Str::startsWith($destination, ['//', '/\\']);
        $isOwnUrl = $destination === url('/') || Str::startsWith($destination, url('/').'/');

        return $isPath || $isOwnUrl ? $destination : '/';
    }
}
