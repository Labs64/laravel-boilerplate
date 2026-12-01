<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * With auth.two_factor.require_for_administrators on, an administrator uses the
 * admin area only after they set up an authenticator app or a passkey. They are
 * sent to their account page, which is outside the admin area, to do it.
 */
class RequireTwoFactorForAdministrators
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (config('auth.two_factor.require_for_administrators')
            && $user?->hasRole('administrator')
            && ! $user->hasEnabledTwoFactorAuthentication()
            && ! $user->hasPasskeysEnabled()) {
            return $request->expectsJson()
                ? abort(403, __('auth.two_factor_required'))
                : redirect()->route('account')->withFlashWarning(__('auth.two_factor_required'));
        }

        return $next($request);
    }
}
