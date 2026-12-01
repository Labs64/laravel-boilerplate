<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auth\User\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PermissionController extends Controller
{
    public function index(): View
    {
        $users = User::with(['roles', 'protectionValidation'])->sortable(['email' => 'asc'])->paginate();

        return view('admin.permissions', ['users' => $users]);
    }

    public function repeat(User $user, Request $request)
    {
        $protectionValidation = protection_validate($user);

        if ($request->expectsJson()) {
            return response($protectionValidation->toArray());
        }

        return redirect()->back();
    }
}
