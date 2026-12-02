<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Auth\Role\Role;
use App\Models\Auth\User\User;
use App\Notifications\Auth\ConfirmEmail;
use App\Rules\Recaptcha;
use App\Rules\UniqueEmail;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Register Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles the registration of new users as well as their
    | validation and creation. By default this controller uses a trait to
    | provide this functionality without requiring any additional code.
    |
    */

    /**
     * Where to redirect users after registration.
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

    /**
     * Get a validator for an incoming registration request.
     *
     * @return \Illuminate\Contracts\Validation\Validator
     */
    protected function validator(array $data)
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

    /**
     * Create a new user instance after a valid registration.
     *
     * @return User
     */
    protected function create(array $data)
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
