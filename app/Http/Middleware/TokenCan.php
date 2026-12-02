<?php

namespace App\Http\Middleware;

use App\Models\Auth\User\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * "token.can:users.manage": the token's user must have each permission now,
 * and the token must have each as an ability. Admin permissions also follow
 * auth.two_factor.require_for_administrators, as the admin area does.
 */
class TokenCan
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        /** @var User $user */
        $user = $request->user();

        foreach ($permissions as $permission) {
            abort_unless($user->hasPermission($permission) && $user->tokenCan($permission), 403);
        }

        if (in_array('admin.access', $permissions, true)
            && config('auth.two_factor.require_for_administrators')
            && ! $user->hasEnabledTwoFactorAuthentication()) {
            abort(403, __('auth.two_factor_required'));
        }

        return $next($request);
    }
}
