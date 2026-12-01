<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use NetLicensing\Context;
use NetLicensing\NetLicensingService;
use NetLicensing\RestException;

class Protection
{
    /**
     * Handle an incoming request.
     *
     * @param  Request  $request
     * @param  string  $productModuleNumber
     * @param  string  $failedRouteName
     * @return mixed
     */
    public function handle($request, Closure $next, $productModuleNumber, $failedRouteName)
    {
        // check if user authenticate
        if (! Auth::guard()->check()) {
            return redirect()->route('login');
        }

        try {
            if (! auth()->user()->hasAccess($productModuleNumber)) {
                return redirect()->route($failedRouteName, [
                    'dest' => url()->current(),
                    'product_module_number' => $productModuleNumber,
                ]);
            }
        } catch (\Exception $e) {
            if ($e instanceof RestException) {

                $authError = false;
                $wiki = 'Check out troubleshooting page at https://github.com/Labs64/laravel-boilerplate/wiki/NetLicensing-Connection-Error';

                if (NetLicensingService::getInstance()->lastCurlInfo()->httpStatusCode == 401) {
                    $authError = true;
                }

                switch (strtoupper((string) config('protection.connection.security_mode'))) {
                    case Context::BASIC_AUTHENTICATION:
                        if (empty(config('protection.connection.username')) || empty(config('protection.connection.password'))) {
                            $authError = true;
                        }
                        break;
                    case Context::APIKEY_IDENTIFICATION:
                        if (empty(config('protection.connection.api_key'))) {
                            $authError = true;
                        }
                        break;
                }

                if ($authError) {
                    throw new RestException($e->getMessage().'; '.$wiki);
                }
            }
        }

        return $next($request);
    }
}
