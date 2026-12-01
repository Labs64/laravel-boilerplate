<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** An administrator who is signed in as a user looks and changes nothing. */
class ReadOnlyWhileImpersonating
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->hasSession() && $request->session()->has('impersonator_id')
            && ! $request->isMethodSafe() && ! $request->routeIs('logout', 'impersonation.stop')) {
            abort(403, __('views.impersonation.read_only'));
        }

        return $next($request);
    }
}
