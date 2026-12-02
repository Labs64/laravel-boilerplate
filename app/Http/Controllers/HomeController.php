<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth', ['except' => ['index']]);
    }

    /**
     * Show the application dashboard.
     *
     * @return View|RedirectResponse
     */
    public function index()
    {
        // Testers go straight to the sign-in page, which lists the sample accounts.
        if (config('app.show_sample_users') && auth()->guest()) {
            return redirect()->route('login');
        }

        return view('welcome');
    }
}
