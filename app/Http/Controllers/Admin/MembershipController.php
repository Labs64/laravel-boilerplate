<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auth\User\User;
use App\Models\Protection\ProtectionValidation;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use NetLicensing\RestException;

class MembershipController extends Controller
{
    /**
     * Who has a valid plan, as NetLicensing last answered: a summary, then every
     * user with their plan, when it was checked, and a way to check again.
     */
    public function index(): View
    {
        $users = User::with(['roles', 'protectionValidation'])->sortable(['email' => 'asc'])->paginate();

        return view('admin.membership', ['users' => $users, 'summary' => $this->summary()]);
    }

    /**
     * @return array{valid: int, invalid: int, unchecked: int, exempt: int}
     */
    private function summary(): array
    {
        $exempt = User::whereHas('roles', fn ($roles) => $roles->whereIn('name', (array) config('protection.except_roles')))->pluck('id');
        $valid = ProtectionValidation::validUserIds((string) config('protection.membership.product_module_number'))->diff($exempt);
        $checked = ProtectionValidation::pluck('user_id')->unique()->diff($exempt);

        return [
            'valid' => $valid->count(),
            'invalid' => $checked->diff($valid)->count(),
            'unchecked' => User::whereNotIn('id', $checked->merge($exempt)->all())->count(),
            'exempt' => $exempt->count(),
        ];
    }

    /** Asks NetLicensing again, even while the stored answer is still current. */
    public function repeat(User $user, Request $request): Response|RedirectResponse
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

        Audit::log('licensing.checked', $user, ['valid' => $protectionValidation->isValid(config('protection.membership.product_module_number'))]);

        if ($request->expectsJson()) {
            return response($protectionValidation->toArray());
        }

        return redirect()->back();
    }
}
