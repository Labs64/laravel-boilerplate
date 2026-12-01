<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Auth\User\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Auth\ResetsPasswords;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class ResetPasswordController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Password Reset Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling password reset requests
    | and uses a simple trait to include this behavior. You're free to
    | explore this trait and override any methods you wish to tweak.
    |
    */

    use ResetsPasswords;

    /**
     * Where to redirect users after resetting their password.
     *
     * @var string
     */
    protected $redirectTo = '/';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest');
    }

    /** Why the user whose password was reset was not signed in. */
    private ?string $refusal = null;

    /**
     * Store the new password, and sign in only a user who may sign in.
     *
     * @param  User  $user
     * @param  string  $password
     */
    protected function resetPassword($user, $password): void
    {
        $this->setUserPassword($user, $password);
        $user->setRememberToken(Str::random(60));
        $user->save();

        event(new PasswordReset($user));

        $this->refusal = $user->signInRefusal();

        if ($this->refusal === null) {
            $this->guard()->login($user);
        }
    }

    /**
     * Get the response for a successful password reset.
     *
     * @param  string  $response
     * @return RedirectResponse|JsonResponse
     */
    protected function sendResetResponse(Request $request, $response)
    {
        if ($this->refusal !== null) {
            return redirect(route('login'))
                ->with('status', __($response))
                ->withErrors(['email' => $this->refusal]);
        }

        return redirect($this->redirectPath())
            ->with('status', __($response));
    }

    /**
     * Get the response for a failed password reset.
     *
     * @param  string  $response
     * @return RedirectResponse
     */
    protected function sendResetFailedResponse(Request $request, $response)
    {
        return redirect()->back()
            ->withInput($request->only('email'))
            // "No such user" is reported like a bad token, to keep accounts private.
            ->withErrors(['email' => __($response === Password::INVALID_USER ? Password::INVALID_TOKEN : $response)]);
    }
}
