<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Auth\User\User;
use App\Notifications\Auth\ConfirmEmail;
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
     * Confirm user email
     *
     * @return RedirectResponse
     */
    public function confirm(User $user)
    {
        $user->confirmed = true;
        $user->save();

        auth()->login($user);

        return redirect()->intended(app(LoginController::class)->redirectPath());
    }

    public function sendEmail(User $user)
    {
        // create confirmation code
        $user->confirmation_code = (string) Str::uuid();
        $user->save();

        // send email
        $user->notify(new ConfirmEmail);

        return back()->with('status', __('auth.confirm'));
    }
}
