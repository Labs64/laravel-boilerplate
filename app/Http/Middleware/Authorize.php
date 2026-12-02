<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Authorize
{
    use AuthorizesRequests;

    /** "authorize:view,backend": the ability, then what it is asked about (a policy name). */
    public function handle(Request $request, Closure $next, string $ability, mixed $attributes = []): Response
    {
        $this->authorize($ability, $attributes);

        return $next($request);
    }
}
