<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auth\User\User;
use Illuminate\Http\Request;
use Illuminate\View\View;
use NetLicensing\RestException;

class PermissionController extends Controller
{
    public function index(): View
    {
        $users = User::with(['roles', 'protectionValidation'])->sortable(['email' => 'asc'])->paginate();

        return view('admin.permissions', ['users' => $users]);
    }

    /** Asks NetLicensing again, even while the stored answer is still current. */
    public function repeat(User $user, Request $request)
    {
        try {
            $protectionValidation = protection_validate($user, fresh: true);
        } catch (RestException $e) {
            // Nothing is granted here: the stored answer stays as it was.
            report($e);

            $message = __('views.membership.repeat_failed', ['email' => $user->email]);

            return $request->expectsJson()
                ? response(['message' => $message], 502)
                : redirect()->back()->withFlashDanger($message);
        }

        if ($request->expectsJson()) {
            return response($protectionValidation->toArray());
        }

        return redirect()->back();
    }
}
