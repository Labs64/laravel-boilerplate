<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * The permission that refused a signed-in user, for the 403 page: the first
 * "can:" check of the route they lack, named as in the permissions matrix.
 */
class MissingPermission
{
    public static function label(Request $request): ?string
    {
        foreach ($request->route()?->gatherMiddleware() ?? [] as $middleware) {
            if (! is_string($middleware) || ! Str::startsWith($middleware, 'can:')) {
                continue;
            }

            $ability = Str::before(Str::after($middleware, 'can:'), ',');

            if (array_key_exists($ability, (array) config('permissions.list')) && Gate::denies($ability)) {
                return __('permissions.'.$ability);
            }
        }

        return null;
    }
}
