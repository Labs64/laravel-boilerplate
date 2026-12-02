<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * An administrator who is signed in as a user looks and changes nothing. Linking
 * a provider starts with a GET, and would let them sign in as the user later.
 */
class ReadOnlyWhileImpersonating
{
    public function handle(Request $request, Closure $next): Response
    {
        $changes = ! $request->isMethodSafe() || $request->routeIs('account.social.link');

        if ($request->hasSession() && $request->session()->has('impersonator_id')
            && $changes && ! $request->routeIs('logout', 'impersonation.stop')) {
            abort(403, __('views.impersonation.read_only'));
        }

        return $next($request);
    }
}
