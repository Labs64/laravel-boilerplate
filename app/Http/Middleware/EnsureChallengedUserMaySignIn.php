<?php

namespace App\Http\Middleware;

use App\Models\Auth\User\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The sign-in rules are asked before the code of the second factor is checked.
 * Somebody who passed the password step could have been suspended since.
 */
class EnsureChallengedUserMaySignIn
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = User::find($request->session()->get('login.id'));
        $refusal = $user?->signInRefusal();

        if ($refusal !== null) {
            $request->session()->forget(['login.id', 'login.remember']);

            return redirect(route('login'))->withErrors(['email' => $refusal]);
        }

        return $next($request);
    }
}
