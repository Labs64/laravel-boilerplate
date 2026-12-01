<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Auth\User\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class ResetPasswordController extends Controller
{
    /** Where the user goes after resetting their password. */
    protected string $redirectTo = '/';

    /** Why the user whose password was reset was not signed in, if they were not. */
    private ?string $notSignedIn = null;

    public function __construct()
    {
        $this->middleware('guest');
    }

    public function showResetForm(Request $request): View
    {
        return view('auth.passwords.reset', ['token' => $request->route('token'), 'email' => $request->email]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $response = Password::broker()->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            fn (User $user, string $password) => $this->resetPassword($user, $password),
        );

        if ($response !== Password::PASSWORD_RESET) {
            return redirect()->back()
                ->withInput($request->only('email'))
                // "No such user" is reported like a bad token, to keep accounts private.
                ->withErrors(['email' => __($response === Password::INVALID_USER ? Password::INVALID_TOKEN : $response)]);
        }

        if ($this->notSignedIn !== null) {
            return redirect(route('login'))
                ->with('status', __($response))
                ->withErrors(['email' => $this->notSignedIn]);
        }

        return redirect($this->redirectTo)->with('status', __($response));
    }

    /**
     * Stores the new password. The user is signed in only when they may sign
     * in, and only when no second factor is needed: a link in an e-mail must
     * not replace the code from their authenticator app.
     */
    private function resetPassword(User $user, string $password): void
    {
        $user->password = Hash::make($password);
        $user->setRememberToken(Str::random(60));
        $user->save();

        event(new PasswordReset($user));

        $this->notSignedIn = $user->signInRefusal();

        if ($this->notSignedIn === null && $user->hasEnabledTwoFactorAuthentication()) {
            $this->notSignedIn = __('auth.reset_needs_code');
        }

        if ($this->notSignedIn === null) {
            Auth::guard()->login($user);
        }
    }
}
