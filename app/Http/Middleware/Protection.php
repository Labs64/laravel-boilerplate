<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use NetLicensing\Context;
use NetLicensing\NetLicensingService;
use NetLicensing\RestException;
use Symfony\Component\HttpFoundation\Response;

class Protection
{
    private const TROUBLESHOOTING = 'Check out troubleshooting page at https://github.com/Labs64/laravel-boilerplate/wiki/NetLicensing-Connection-Error';

    /**
     * Lets the request through only when the user is licensed. A check that fails
     * with an error blocks the request: the exception is reported and not caught.
     */
    public function handle(Request $request, Closure $next, string $productModuleNumber, string $failedRouteName): Response
    {
        // check if user authenticate
        if (! Auth::guard()->check()) {
            return redirect()->route('login');
        }

        try {
            $hasAccess = auth()->user()->hasAccess($productModuleNumber);
        } catch (RestException $e) {
            if ($this->isCredentialsError()) {
                throw new RestException($e->getMessage().'; '.self::TROUBLESHOOTING, 0, $e);
            }

            throw $e;
        }

        if (! $hasAccess) {
            // Licensing off: the page does not exist, and there is no plan to offer.
            abort_unless(config('protection.enabled'), 404);

            if ($request->expectsJson()) {
                abort(403, __('views.api.unlicensed'));
            }

            return redirect()->route($failedRouteName, [
                'dest' => url()->current(),
                'product_module_number' => $productModuleNumber,
            ]);
        }

        return $next($request);
    }

    /** Whether the credentials are missing or NetLicensing rejected them. */
    private function isCredentialsError(): bool
    {
        // The status is missing when the client failed before sending a request.
        if ((NetLicensingService::getInstance()->lastCurlInfo()->httpStatusCode ?? null) == 401) {
            return true;
        }

        return match (strtoupper((string) config('protection.connection.security_mode'))) {
            Context::BASIC_AUTHENTICATION => empty(config('protection.connection.username')) || empty(config('protection.connection.password')),
            Context::APIKEY_IDENTIFICATION => empty(config('protection.connection.api_key')),
            default => false,
        };
    }
}
