<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * The sign-in page and signing out. The form is processed by Fortify (see
 * routes/web.php and FortifyServiceProvider), which applies the sign-in rules
 * and asks for the second factor.
 */
class LoginController extends Controller
{
    public function __construct()
    {
        $this->middleware('guest', ['except' => 'logout']);
    }

    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function logout(Request $request): RedirectResponse
    {
        // Signed in as a user: their remember token is not theirs to cycle.
        $request->session()->has('impersonator_id') ? Auth::guard()->forgetUser() : Auth::guard()->logout();

        // Remove the socialite session variable if it exists
        $request->session()->forget(config('auth.socialite.session_name'));

        $request->session()->flush();

        $request->session()->regenerate();

        return redirect('/');
    }
}
