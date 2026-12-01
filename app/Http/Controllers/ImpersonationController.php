<?php

namespace App\Http\Controllers;

use App\Models\Auth\User\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * An administrator signs in as a user to see what they see. Read-only (see
 * ReadOnlyWhileImpersonating), never into another administrator, audited.
 */
class ImpersonationController extends Controller
{
    public function start(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();

        abort_unless($actor->hasRole('administrator'), 403);
        abort_if($request->session()->has('impersonator_id') || $user->is($actor) || $user->hasRole('administrator'), 403);

        // A way of signing in, so the sign-in rules are asked.
        if ($refusal = $user->signInRefusal()) {
            return redirect()->back()->withFlashDanger(strip_tags($refusal));
        }

        Audit::log('security.impersonation_started', $user);

        $passkey = $request->session()->get('auth.signed_in_with_passkey', false);
        $this->switchTo($request, $user);
        $request->session()->put(['impersonator_id' => $actor->getKey(), 'impersonator_passkey' => $passkey]);

        return redirect('/');
    }

    public function stop(Request $request): RedirectResponse
    {
        $admin = User::find($request->session()->get('impersonator_id'));

        if (! $admin) {
            $request->session()->forget('impersonator_id');

            return redirect('/');
        }

        Audit::log('security.impersonation_stopped', $request->user());

        $passkey = $request->session()->get('impersonator_passkey', false);
        $request->session()->forget(['impersonator_id', 'impersonator_passkey']);

        if ($refusal = $admin->signInRefusal()) {
            Auth::guard()->forgetUser();
            $request->session()->flush();
            $request->session()->regenerate();

            return redirect()->route('login')->withErrors(['email' => $refusal]);
        }

        $this->switchTo($request, $admin);
        $request->session()->put('auth.signed_in_with_passkey', $passkey);

        return redirect()->route('admin.users');
    }

    /** Changes who the session belongs to, without the events and tokens of a sign-in. */
    private function switchTo(Request $request, User $user): void
    {
        $guard = Auth::guard();

        $request->session()->put($guard->getName(), $user->getAuthIdentifier());
        $request->session()->forget(['password_hash_'.config('auth.defaults.guard'), 'auth.password_confirmed_at', 'auth.signed_in_with_passkey']);
        $request->session()->regenerate();

        $guard->setUser($user);
    }
}
