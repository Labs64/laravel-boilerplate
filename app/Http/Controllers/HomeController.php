<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Auth\User\User;
use App\Support\Membership;
use App\Support\Menu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    /** The public start page. Signed-in users go on to their home page. */
    public function index(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route('home');
        }

        // Testers go straight to the sign-in page, which lists the sample accounts.
        if (config('app.show_sample_users')) {
            return redirect()->route('login');
        }

        return view('welcome');
    }

    /**
     * Where a user starts: the areas their roles open, their membership, how well
     * their account is protected, and the latest announcements.
     */
    public function home(Request $request, Menu $menu, Membership $membership): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('home', [
            'user' => $user,
            'areas' => $menu->areas(),
            'administration' => $menu->administration(),
            'membership' => $membership->status($user),
            'security' => [
                'confirmed' => (bool) $user->confirmed,
                'two_factor' => $user->hasEnabledTwoFactorAuthentication(),
                'passkeys' => $user->passkeys()->exists(),
            ],
            'announcements' => $user->can('announcements.view') ? Announcement::latest()->limit(3)->get() : collect(),
        ]);
    }
}
