<?php

namespace App\Http\Controllers;

use App\Models\Auth\User\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MembershipController extends Controller
{
    public function index(Request $request)
    {
        /** @var User $user */
        $user = $request->user();
        $membership = ['valid' => true, 'shopUrl' => null, 'expires' => null];

        if ($user->protectionValidation) {
            $membership['expires'] = $this->expiry($user);
            $successUrl = route('protection.membership.clear_validation_cache', ['dest' => url()->current()]);
            $membership['shopUrl'] = protection_shop_token($user, $successUrl, url()->current())->shop_url;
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
            'shopUrl' => protection_shop_token($user, $successUrl, url('/'))->shop_url,
        ]);
    }

    public function clearValidationCache(Request $request)
    {
        $request->user()->protectionValidation?->delete();

        return redirect($this->destination($request));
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
