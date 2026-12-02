<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * First in the "api" group: the API answers 404 while config/api.php has it
 * off, and always answers JSON (401 rather than a redirect to the login page).
 */
class EnsureApiIsEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set('Accept', 'application/json');

        abort_unless(config('api.enabled'), 404);

        return $next($request);
    }
}
