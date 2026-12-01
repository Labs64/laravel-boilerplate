<?php

namespace App\Listeners\Auth;

use Illuminate\Auth\Events\Login;

class LoginListener
{
    /** Stores when the user signed in, whichever way they did. */
    public function handle(Login $event): void
    {
        $event->user->forceFill(['last_login' => now()])->save();
    }
}
