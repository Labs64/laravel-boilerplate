<?php

namespace App\Support;

use App\Models\Auth\User\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * A link or a provider that proves who somebody is does not replace the code
 * of their authenticator app. Ways of signing in other than the password form
 * ask here: a user with two-factor authentication is sent to the page that
 * asks for the code, which signs them in (after the sign-in rules, see
 * EnsureChallengedUserMaySignIn).
 */
class TwoFactorChallenge
{
    /** The redirect to the code page, or null when the user has no second factor to give. */
    public static function for(Request $request, User $user): ?RedirectResponse
    {
        if (! $user->hasEnabledTwoFactorAuthentication()) {
            return null;
        }

        $request->session()->put(['login.id' => $user->getKey(), 'login.remember' => false]);

        return redirect()->route('two-factor.login');
    }
}
