<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Auth\Role\Role;
use App\Models\Auth\User\User;
use App\Notifications\Auth\ConfirmEmail;
use App\Rules\Recaptcha;
use App\Rules\UniqueEmail;
use Illuminate\Auth\Events\Registered;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    /** Where users go after registering, when they may sign in at once. */
    protected string $redirectTo = '/';

    public function __construct()
    {
        $this->middleware('guest');
    }

    /** @param  array<string, mixed>  $data */
    protected function validator(array $data): ValidatorContract
    {
        $rules = [
            'name' => 'required|max:255',
            'email' => ['required', 'email', 'max:255', new UniqueEmail],
            'password' => ['required', 'confirmed', Password::defaults()],
        ];

        if ($this->asksToAcceptTerms()) {
            $rules['terms'] = 'accepted';
        }

        if (config('auth.captcha.registration')) {
            $rules['g-recaptcha-response'] = ['required', new Recaptcha];
        }

        return Validator::make($data, $rules);
    }

    /** @param  array<string, mixed>  $data */
    protected function create(array $data): User
    {
        /** @var User $user */
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => bcrypt($data['password']),
            'confirmation_code' => (string) Str::uuid(),
            'confirmed' => false,
        ]);

        if ($this->asksToAcceptTerms()) {
            $user->forceFill(['terms_accepted_at' => now()])->save();
        }

        if (config('auth.users.default_role')) {
            $user->roles()->attach(Role::firstOrCreate(['name' => config('auth.users.default_role')]));
        }

        return $user;
    }

    /** Whether the form asks to accept the terms and the privacy policy (config/legal.php). */
    private function asksToAcceptTerms(): bool
    {
        return config('legal.pages') && config('legal.accept_at_registration');
    }

    public function showRegistrationForm(): View
    {
        return view('auth.register');
    }

    /**
     * Handle a registration request for the application. Someone who has to
     * confirm their address first is not signed in.
     */
    public function register(Request $request): RedirectResponse
    {
        $this->validator($request->all())->validate();

        event(new Registered($user = $this->create($request->all())));

        if (config('auth.users.confirm_email') && ! $user->confirmed) {
            $user->notify(new ConfirmEmail);

            return redirect(route('login'));
        }

        Auth::guard()->login($user);

        return redirect($this->redirectTo);
    }
}
