<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auth\User\User;
use App\Models\Protection\ProtectionValidation;
use App\Support\LogStats;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

class DashboardController extends Controller
{
    /**
     * What an administrator should know at a glance: who joined, who needs help,
     * how many plans are active and how well accounts are protected, then the
     * newest users, the latest changes and the logs, each for the viewers whose
     * permissions open the screen it leads to.
     */
    public function index(Request $request): View
    {
        /** @var User $viewer */
        $viewer = $request->user();

        $counts = [
            'users' => User::count(),
            'users_new' => User::where('created_at', '>=', now()->subDays(7))->count(),
            'users_unconfirmed' => User::where('confirmed', false)->count(),
            'users_inactive' => User::where('active', false)->count(),
            'two_factor' => User::whereNotNull('two_factor_confirmed_at')->count(),
            'memberships' => $this->activeMemberships(),
        ];

        return view('admin.dashboard', [
            'counts' => $counts,
            'recentUsers' => $viewer->can('users.manage') ? User::latest()->limit(6)->get() : null,
            'recentActivity' => $viewer->can('activity.view') ? Activity::with('causer')->latest()->limit(8)->get() : null,
        ]);
    }

    public function getLogChartData(Request $request, LogStats $logs): JsonResponse
    {
        $data = $request->validate([
            'start' => 'required|date|before_or_equal:now',
            'end' => 'required|date|after_or_equal:start',
        ]);

        // At most one year of days, so a typo cannot make the request run forever.
        abort_if(Carbon::parse($data['start'])->diffInDays($data['end']) > 366, 422);

        return response()->json($logs->between(Carbon::parse($data['start']), Carbon::parse($data['end'])));
    }

    /** The users whose stored validation says that their plan is valid. */
    private function activeMemberships(): int
    {
        $module = config('protection.membership.product_module_number');

        return ProtectionValidation::where('ttl', '>', now())->get()
            ->filter(fn (ProtectionValidation $validation) => $validation->isValid($module))
            ->count();
    }

    public function getRegistrationChartData(): JsonResponse
    {
        $data = ['registration_form' => User::whereDoesntHave('providers')->count()];

        foreach (['google', 'facebook', 'twitter'] as $provider) {
            $data[$provider] = User::whereHas('providers', fn ($query) => $query->where('provider', $provider))->count();
        }

        return response()->json($data);
    }
}
