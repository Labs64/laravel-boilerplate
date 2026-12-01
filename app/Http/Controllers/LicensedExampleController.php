<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * An example of a feature that needs a licence. The route in routes/web.php
 * asks for it, with the "protection" middleware; this class and its view
 * know nothing about licensing. To copy or delete it, see
 * .claude/skills/add-licensed-feature.
 */
class LicensedExampleController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('member.example', ['user' => $request->user()]);
    }
}
