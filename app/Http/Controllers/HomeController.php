<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Auth\User\User;
use App\Support\Access;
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

        return view('welcome');
    }

    /**
     * Where a user starts: the areas their roles open, their membership, how well
     * their account is protected, and the latest announcements.
     */
    public function home(Request $request, Menu $menu, Membership $membership, Access $access): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('home', [
            'user' => $user,
            // An area the role opens but the plan does not (yet) is marked.
            'areas' => array_map(fn (array $area) => $area + [
                'needs_plan' => $area['can'] && $access->needsEntitlement($area['can'])
                    && ! $access->decide($user, $area['can'])['allowed'],
            ], $menu->areas()),
            'administration' => $menu->administration(),
            // What waits for this user in the administration, when their role manages users.
            'attention' => $user->hasPermission('users.manage')
                ? User::where('confirmed', false)->orWhere('active', false)->count()
                : null,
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
