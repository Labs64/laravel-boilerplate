<?php

namespace App\Listeners\Auth;

use Illuminate\Auth\Events\Login;

class LoginListener
{
    /**
     * Stores when the user signed in, whichever way they did, and whether a
     * passkey did it: that is a second factor of its own for this session.
     */
    public function handle(Login $event): void
    {
        $event->user->forceFill(['last_login' => now()])->save();

        session(['auth.signed_in_with_passkey' => request()->routeIs('passkey.login')]);
    }
}
