<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs out a user who may no longer sign in, for example after being
 * deactivated. Covers existing sessions and "remember me" cookies.
 */
class EndRefusedSessions
{
    public function handle(Request $request, Closure $next): Response
    {
        $refusal = $request->user()?->signInRefusal();

        if ($refusal === null) {
            return $next($request);
        }

        // Also replaces the "remember me" token, so old cookies stop working.
        Auth::logout();

        // Data routes of packages can arrive without a session.
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        if ($request->expectsJson() || ! $request->hasSession()) {
            return response()->json(['message' => strip_tags($refusal)], 401);
        }

        return redirect()->route('login')->withErrors(['email' => $refusal]);
    }
}
