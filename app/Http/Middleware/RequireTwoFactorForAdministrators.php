<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * With auth.two_factor.require_for_administrators on, whoever may enter the admin
 * area (the administrators, and roles with "admin.access") uses it only with
 * two-factor authentication on, or in a session signed in with a passkey. They are
 * sent to their account page, which is outside the admin area, to do it.
 */
class RequireTwoFactorForAdministrators
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (config('auth.two_factor.require_for_administrators')
            && $user?->hasPermission('admin.access')
            // With two-factor authentication on, every password sign-in gave a code. A passkey
            // counts when this session was signed in with it; having one does not.
            && ! $user->hasEnabledTwoFactorAuthentication()
            && ! $request->session()->get('auth.signed_in_with_passkey', false)) {
            return $request->expectsJson()
                ? abort(403, __('auth.two_factor_required'))
                : redirect()->route('account')->withFlashWarning(__('auth.two_factor_required'));
        }

        return $next($request);
    }
}
