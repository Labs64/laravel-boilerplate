<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Auth\SocialLoginController;
use App\Models\Auth\Role\Role;
use App\Models\Auth\User\User;
use App\Notifications\Auth\ConfirmEmail;
use App\Rules\UniqueEmail;
use App\Support\Membership;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountController extends Controller
{
    /** Session key of a recent identity check at a social provider. */
    public const CONFIRMATION = 'identity_confirmed';

    private const CONFIRMATION_MINUTES = 5;

    public function show(Request $request, Membership $membership): View
    {
        /** @var User $user */
        $user = $request->user();
        $status = $membership->status($user);

        $configured = SocialLoginController::configuredProviders();

        return view('account.index', [
            'user' => $user,
            'configured' => $configured,
            // A linked provider stays listed, so it can be unlinked after its credentials are gone.
            'providers' => $user->providers->pluck('provider')->merge($configured)->unique()->sort()->values(),
            'sessions' => $this->sessions($request),
            'confirmProviders' => $this->confirmationProviders($user),
            'identityConfirmed' => $this->hasConfirmedIdentity($request, $user),
            'grantable' => ApiTokenController::grantable($user),
            'membership' => $status,
            // Read-only while signed in as somebody else, so no shop link is made for them.
            'shopUrl' => $status['required'] && ! session('impersonator_id') ? $membership->shopUrl($user, '/account') : null,
        ]);
    }

    /**
     * Asks for the password, then returns to the account page. Used by the
     * script that adds a passkey, whose requests cannot be redirected.
     */
    public function confirmPassword(Request $request): RedirectResponse
    {
        $request->session()->put('url.intended', route('account'));

        return redirect()->route('password.confirm');
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $rules = ['name' => ['required', 'string', 'max:255']];

        if (config('auth.users.change_email')) {
            $rules['email'] = ['required', 'email', 'max:255', new UniqueEmail($user->id)];
        }

        $data = $request->validate($rules);

        $user->name = $data['name'];

        // Only the case differs: the stored address stays, it may be a licensee number.
        $emailChanged = isset($data['email']) && ! $user->hasEmail($data['email']);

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
        /** @var User $user */
        $user = $request->user();

        if (! $this->hasConfirmedIdentity($request, $user)) {
            $request->validate(['password' => ['required', 'current_password']]);
        }

        // Read before the transaction: its first query has to be the lock.
        $isAdministrator = $user->hasRole('administrator');

        $deleted = DB::transaction(function () use ($user, $isAdministrator): bool {
            if ($isAdministrator) {
                // Administrators leave one at a time. Without the lock, two of
                // them could each count on the other and both delete themselves.
                Role::whereName('administrator')->lockForUpdate()->first();

                if (! $this->hasAnotherAdministrator($user)) {
                    return false;
                }
            }

            return (bool) $user->delete();
        });

        if (! $deleted) {
            return back()->withErrors(['password' => __('views.account.delete.last_admin')]);
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('status', __('views.account.delete.done'));
    }

    /**
     * Send a user without a password they know to a provider, to prove who they are.
     */
    public function confirmIdentity(Request $request, string $provider): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless(in_array($provider, $this->confirmationProviders($user), true), 404);

        session()->forget('social_link');
        session(['social_confirm' => $provider]);

        return redirect()->route('social.redirect', [$provider]);
    }

    public function linkProvider(string $provider): RedirectResponse
    {
        abort_unless(in_array($provider, SocialLoginController::configuredProviders(), true), 404);

        // The provider round trip returns to the sign-in callback, which reads this.
        session()->forget('social_confirm');
        session(['social_link' => true]);

        return redirect()->route('social.redirect', [$provider]);
    }

    public function unlinkProvider(Request $request, string $provider): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        // No mail reaches a made-up address, so a provider is the only way back in.
        if ($user->email_is_placeholder && array_diff($this->usableProviders($user), [$provider]) === []) {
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
     *
     * @return Collection<int, \stdClass>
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

    /**
     * Linked providers that can still sign the user in.
     *
     * @return list<string>
     */
    private function usableProviders(User $user): array
    {
        return array_values(array_intersect(
            SocialLoginController::configuredProviders(),
            $user->providers->pluck('provider')->all(),
        ));
    }

    /**
     * Providers that may confirm the user's identity instead of a password.
     * Only for accounts whose password can neither be known nor reset.
     *
     * @return list<string>
     */
    private function confirmationProviders(User $user): array
    {
        return $user->email_is_placeholder ? $this->usableProviders($user) : [];
    }

    private function hasConfirmedIdentity(Request $request, User $user): bool
    {
        $confirmation = $request->session()->get(self::CONFIRMATION);

        return $user->email_is_placeholder
            && is_array($confirmation)
            && $confirmation['user'] === $user->id
            && $confirmation['at'] >= now()->subMinutes(self::CONFIRMATION_MINUTES)->timestamp;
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
