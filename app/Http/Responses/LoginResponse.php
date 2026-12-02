<?php

namespace App\Http\Responses;

use App\Models\Auth\User\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;

/**
 * After signing in, an administrator lands on the dashboard and everybody else
 * in the member area, whichever page was asked for before.
 */
class LoginResponse implements LoginResponseContract, TwoFactorLoginResponseContract
{
    public function toResponse($request): JsonResponse|RedirectResponse
    {
        /** @var Request $request */
        if ($request->wantsJson()) {
            return new JsonResponse('', 204);
        }

        return static::redirectAfterSignIn($request->user());
    }

    public static function redirectAfterSignIn(User $user): RedirectResponse
    {
        session()->forget('url.intended');

        return redirect()->route($user->hasRole('administrator') ? 'admin.dashboard' : 'protection.membership');
    }
}
