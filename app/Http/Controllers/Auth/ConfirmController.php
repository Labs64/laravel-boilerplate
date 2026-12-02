<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Responses\LoginResponse;
use App\Models\Auth\User\User;
use App\Notifications\Auth\ConfirmEmail;
use App\Support\TwoFactorChallenge;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class ConfirmController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest');
    }

    /**
     * Confirm user email, and sign the user in the first time the link is used.
     *
     * @return RedirectResponse
     */
    public function confirm(User $user)
    {
        // A link that was used before must not work as a way to sign in.
        if ($user->confirmed) {
            return redirect(route('login'))->with('status', __('auth.confirmed'));
        }

        $user->confirmed = true;
        $user->save();

        if ($refusal = $user->signInRefusal()) {
            return redirect(route('login'))->withErrors(['email' => $refusal]);
        }

        if ($challenge = TwoFactorChallenge::for(request(), $user)) {
            return $challenge;
        }

        auth()->login($user);

        return LoginResponse::redirectAfterSignIn($user);
    }

    /**
     * Send the confirmation mail again. The answer is the same for every
     * address, so that it does not reveal who has an account.
     */
    public function sendEmail(string $email)
    {
        $user = User::where('email', $email)->first();

        if ($user && ! $user->confirmed) {
            // create confirmation code
            $user->confirmation_code = (string) Str::uuid();
            $user->save();

            // send email
            $user->notify(new ConfirmEmail);
        }

        return back()->with('status', __('auth.confirm'));
    }
}
