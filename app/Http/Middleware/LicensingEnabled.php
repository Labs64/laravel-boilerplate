<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The membership pages exist only while licensing is on (protection.enabled).
 * Checked on each request rather than when routes are registered, so that the
 * route cache and the tests follow the setting.
 */
class LicensingEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(config('protection.enabled'), 404);

        return $next($request);
    }
}
