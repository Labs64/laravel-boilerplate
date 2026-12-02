<?php

namespace App\Http\Middleware;

use App\Support\LoopbackHost;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The shop of a local installation links back to protection.defaults.shop.local_return_host,
 * because NetLicensing refuses localhost. That name reaches this application, but without
 * the visitor's session, so the request goes on to the same page at APP_URL.
 */
class ReturnFromShop
{
    public function handle(Request $request, Closure $next): Response
    {
        $application = (string) config('app.url');
        $applicationHost = parse_url($application, PHP_URL_HOST);
        $isReturn = $request->getHost() === config('protection.defaults.shop.local_return_host');

        if ($isReturn && $request->getHost() !== $applicationHost && LoopbackHost::is($applicationHost)) {
            return redirect()->away(rtrim($application, '/').$request->getRequestUri());
        }

        return $next($request);
    }
}
