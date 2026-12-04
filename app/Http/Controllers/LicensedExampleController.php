<?php

namespace App\Http\Controllers;

use App\Support\Access;
use App\Support\Membership;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * An example of a feature that needs a licence. The route in routes/web.php
 * asks for it, with the "protection" middleware. The page explains to the
 * developer why the signed-in user may open it (the decision of Access and
 * the plan from Membership) and where to continue. To copy or delete it, see
 * .claude/skills/add-licensed-feature.
 */
class LicensedExampleController extends Controller
{
    public function __invoke(Request $request, Access $access, Membership $membership): View
    {
        $user = $request->user();

        return view('member.example', [
            'user' => $user,
            'decision' => $access->decide($user, 'members.view'),
            'status' => $membership->status($user),
            'testMode' => config('protection.driver') === 'fake',
        ]);
    }
}
