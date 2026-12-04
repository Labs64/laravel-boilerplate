<?php

namespace App\Http\Controllers;

use App\Models\Auth\User\User;
use App\Support\Access;
use App\Support\Membership;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use NetLicensing\RestException;

/**
 * The membership page: the user's plan as NetLicensing validates it, a link to
 * buy or extend it in the NetLicensing Shop, and the plans. The access-denied
 * page is the same, for an area that needs a valid plan.
 */
class MembershipController extends Controller
{
    public function __construct(private Membership $membership) {}

    public function index(Request $request): View
    {
        return $this->page($request->user(), Str::start($request->path(), '/'), denied: false);
    }

    public function failed(Request $request): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $destination = $this->destination($request);

        // Back only when the check that refused now passes: the module (and feature)
        // it names, or else the membership. Anything else would send the user round in circles.
        $module = $request->string('product_module_number')->toString();
        $feature = $request->string('feature')->toString() ?: null;
        $passes = $module !== '' || $feature !== null
            ? $module !== '' && $user->hasAccess($module, $feature)
            : (bool) $this->membership->status($user)['valid'];

        if ($passes) {
            return redirect($destination);
        }

        return $this->page($user, $this->path($destination), denied: true, feature: $feature);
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
        return redirect()->route('protection.membership')
            ->withFlashSuccess(__('views.membership.page.checked', ['time' => now()->isoFormat('LT')]));
    }

    /**
     * The shop's return address: forgets the stored answer so that a new plan
     * counts at once. A GET, because the shop sends the browser here; only the
     * signed link from Membership::shopUrl() clears anything, and never while an
     * administrator is signed in as the user. Any other request just follows dest.
     */
    public function clearValidationCache(Request $request): RedirectResponse
    {
        if ($request->hasValidSignature() && ! session('impersonator_id')) {
            $request->user()->protectionValidation?->delete();
        }

        return redirect($this->destination($request));
    }

    private function page(User $user, string $returnPath, bool $denied, ?string $feature = null): View
    {
        $status = $this->membership->status($user);
        $plans = $this->membership->plans();

        // Why the plans could not be read is for administrators; users just don't see the list.
        if (! $user->can('membership.manage')) {
            $plans['plansNote'] = null;
        }

        return view('membership', $plans + [
            'status' => $status,
            'denied' => $denied,
            'deniedFeature' => $feature !== null ? Access::featureLabel($feature) : null,
            'deniedFeatureKey' => $feature,
            // A shop token is made in the user's name, so an administrator signed in as them gets none.
            'shopUrl' => $status['required'] && ! session('impersonator_id') ? $this->membership->shopUrl($user, $returnPath) : null,
        ]);
    }

    /**
     * A destination as a path. The shop's return address must not name this
     * host: NetLicensing refuses one with "localhost" anywhere in it.
     */
    private function path(string $destination): string
    {
        return Str::startsWith($destination, url('/')) ? Str::start(Str::after($destination, url('/')), '/') : $destination;
    }

    /** The "dest" query parameter, limited to pages of this application. */
    private function destination(Request $request): string
    {
        $destination = (string) $request->query('dest', '/');
        $isPath = Str::startsWith($destination, '/') && ! Str::startsWith($destination, ['//', '/\\']);
        $isOwnUrl = $destination === url('/') || Str::startsWith($destination, url('/').'/');

        return $isPath || $isOwnUrl ? $destination : '/';
    }
}
