<?php

namespace App\Http\Controllers;

use App\Models\Auth\User\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use NetLicensing\RestException;

class MembershipController extends Controller
{
    public function index(Request $request)
    {
        /** @var User $user */
        $user = $request->user();
        $membership = ['valid' => true, 'shopUrl' => null, 'expires' => null, 'shopRequested' => false];

        if ($user->protectionValidation) {
            $membership['expires'] = $this->expiry($user);
            $successUrl = route('protection.membership.clear_validation_cache', ['dest' => url()->current()]);
            $membership['shopUrl'] = $this->shopUrl($user, $successUrl, url()->current());
            $membership['shopRequested'] = true;
        }

        return view('membership', $membership);
    }

    public function failed(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->protectionValidation) {
            return redirect($this->destination($request));
        }

        $successUrl = route('protection.membership.clear_validation_cache', ['dest' => url($this->destination($request))]);

        return view('membership', [
            'valid' => false,
            'expires' => $this->expiry($user),
            'shopUrl' => $this->shopUrl($user, $successUrl, url('/')),
            'shopRequested' => true,
        ]);
    }

    public function clearValidationCache(Request $request)
    {
        $request->user()->protectionValidation?->delete();

        return redirect($this->destination($request));
    }

    /** A link to the shop, or null when NetLicensing cannot provide one. The page works without it. */
    private function shopUrl(User $user, string $successUrl, string $cancelUrl): ?string
    {
        try {
            return protection_shop_token($user, $successUrl, $cancelUrl)->shop_url;
        } catch (RestException $e) {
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
    private function destination(Request $request): string
    {
        $destination = (string) $request->query('dest', '/');
        $isPath = Str::startsWith($destination, '/') && ! Str::startsWith($destination, ['//', '/\\']);
        $isOwnUrl = $destination === url('/') || Str::startsWith($destination, url('/').'/');

        return $isPath || $isOwnUrl ? $destination : '/';
    }
}
