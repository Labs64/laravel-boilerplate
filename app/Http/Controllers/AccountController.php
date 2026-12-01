<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Auth\SocialLoginController;
use App\Models\Auth\User\SocialAccount;
use App\Models\Auth\User\User;
use App\Notifications\Auth\ConfirmEmail;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function show(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $configured = SocialLoginController::configuredProviders();

        return view('account.index', [
            'user' => $user,
            'configured' => $configured,
            // A linked provider stays listed, so it can be unlinked after its credentials are gone.
            'providers' => $user->providers->pluck('provider')->merge($configured)->unique()->sort()->values(),
            'sessions' => $this->sessions($request),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $rules = ['name' => ['required', 'string', 'max:255']];

        if (config('auth.users.change_email')) {
            $rules['email'] = ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)];
        }

        $data = $request->validate($rules);

        $user->name = $data['name'];

        $emailChanged = isset($data['email']) && $data['email'] !== $user->email;

        // A new address has to be confirmed before it may sign in.
        $needsConfirmation = $emailChanged && config('auth.users.confirm_email');

        if ($emailChanged) {
            $user->email = $data['email'];
        }

        if ($needsConfirmation) {
            $user->confirmed = false;
            $user->confirmation_code = (string) Str::uuid();
        }

        $user->save();

        if ($needsConfirmation) {
            $user->notify(new ConfirmEmail);
            Auth::logout();

            return redirect(route('login'))->with('status', __('auth.need_confirm'));
        }

        return back()->with('status', __('views.account.profile.updated'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        /** @var User $user */
        $user = $request->user();

        $user->password = bcrypt($data['password']);
        $user->save();

        // This session keeps its place: AuthenticateSession stores the new hash
        // after the response, and ends every other session that still has the old one.
        return back()->with('status', __('views.account.password.updated'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);

        /** @var User $user */
        $user = $request->user();

        if ($user->hasRole('administrator') && ! $this->hasAnotherAdministrator($user)) {
            return back()->withErrors(['password' => __('views.account.delete.last_admin')]);
        }

        Auth::logout();
        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('status', __('views.account.delete.done'));
    }

    public function linkProvider(string $provider): RedirectResponse
    {
        abort_unless(in_array($provider, SocialLoginController::configuredProviders(), true), 404);

        // The provider round trip returns to the sign-in callback, which reads this.
        session(['social_link' => true]);

        return redirect()->route('social.redirect', [$provider]);
    }

    public function unlinkProvider(Request $request, string $provider): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        // An address made up for a provider that sent none can receive no mail,
        // so that provider is the only sure way back into the account.
        if ($user->providers->contains(fn (SocialAccount $account) => $account->provider === $provider
            && $user->email === "{$account->provider_id}@{$provider}.com")) {
            return back()->withErrors(['social' => __('views.account.social.needed')]);
        }

        $user->providers()->where('provider', $provider)->delete();

        return back()->with('status', __('views.account.social.unlinked'));
    }

    public function destroySession(Request $request, string $session): RedirectResponse
    {
        abort_if($session === $request->session()->getId(), 404);

        /** @var User $user */
        $user = $request->user();

        $this->sessionQuery($user)->where('id', $session)->delete();

        // Otherwise a "remember me" cookie would sign that device straight in again.
        $user->setRememberToken(Str::random(60));
        $user->save();

        if ($request->hasCookie(Auth::getRecallerName())) {
            Auth::login($user, true);
        }

        return back()->with('status', __('views.account.sessions.removed'));
    }

    /**
     * The user's devices. Only the database session driver can list them.
     */
    private function sessions(Request $request): Collection
    {
        if (config('session.driver') !== 'database') {
            return collect();
        }

        /** @var User $user */
        $user = $request->user();

        return $this->sessionQuery($user)
            ->where('last_activity', '>=', now()->subMinutes((int) config('session.lifetime'))->timestamp)
            ->orderByDesc('last_activity')
            ->get();
    }

    private function sessionQuery(User $user): Builder
    {
        return DB::connection(config('session.connection'))
            ->table(config('session.table', 'sessions'))
            ->where('user_id', $user->id);
    }

    private function hasAnotherAdministrator(User $user): bool
    {
        // Only an administrator who may sign in can take over.
        return User::whereKeyNot($user->id)
            ->whereHas('roles', fn ($query) => $query->whereName('administrator'))
            ->where('active', true)
            ->when(config('auth.users.confirm_email'), fn ($query) => $query->where('confirmed', true))
            ->exists();
    }
}
