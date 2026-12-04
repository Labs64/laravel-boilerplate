<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\Installation\Doctor;
use App\Http\Controllers\Auth\SocialLoginController;
use App\Http\Controllers\Controller;
use App\Models\Auth\User\SocialAccount;
use App\Models\Auth\User\User;
use App\Models\Protection\ProtectionValidation;
use App\Support\Attention;
use App\Support\LogStats;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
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
    public function index(Request $request, Attention $attention): View
    {
        /** @var User $viewer */
        $viewer = $request->user();

        $counts = [
            'users' => User::count(),
            'users_new' => User::where('created_at', '>=', now()->subDays(7))->count(),
            'users_unconfirmed' => User::where('confirmed', false)->count(),
            'users_inactive' => User::where('active', false)->count(),
            'two_factor' => User::whereNotNull('two_factor_confirmed_at')->count(),
            'memberships' => config('protection.enabled') ? $this->activeMemberships() : null,
        ];

        return view('admin.dashboard', [
            'counts' => $counts,
            'attention' => $attention->for($viewer),
            'quickActions' => $attention->quickActions($viewer),
            'signups' => $this->signups(),
            'doctorFailures' => collect((new Doctor)->checks())->reject(fn (array $row) => $row['ok'])->values(),
            'recentUsers' => $viewer->can('users.manage') ? User::latest()->limit(6)->get() : null,
            'recentActivity' => $viewer->can('activity.view') ? Activity::with('causer')->latest()->limit(6)->get() : null,
        ]);
    }

    /**
     * New accounts on each of the last 14 days, oldest first. Grouped in PHP so
     * that it works the same on SQLite, MariaDB and PostgreSQL.
     *
     * @return list<array{date: Carbon, count: int}>
     */
    private function signups(): array
    {
        $first = now()->subDays(13)->startOfDay();
        $byDay = User::where('created_at', '>=', $first)->pluck('created_at')
            ->countBy(fn ($created) => Carbon::parse($created)->toDateString());

        return collect(range(0, 13))->map(fn (int $offset) => [
            'date' => $first->copy()->addDays($offset),
            'count' => (int) ($byDay[$first->copy()->addDays($offset)->toDateString()] ?? 0),
        ])->all();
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

    /**
     * The users whose stored validation says that their plan is valid. Kept for
     * a minute: the dashboard is the administrators' landing page.
     */
    private function activeMemberships(): int
    {
        $module = (string) config('protection.membership.product_module_number');

        return Cache::remember('dashboard.active_memberships.'.$module, 60, fn () => ProtectionValidation::validUserIds($module)->count());
    }

    /**
     * How people sign in: the accounts with no linked provider, then the accounts
     * linked to each provider. An account linked to two providers counts for both.
     */
    public function getRegistrationChartData(): JsonResponse
    {
        $linked = SocialAccount::query()
            ->selectRaw('provider, count(distinct user_id) as accounts')
            ->groupBy('provider')
            ->pluck('accounts', 'provider');

        $data = ['registration_form' => User::whereDoesntHave('providers')->count()];

        foreach (SocialLoginController::PROVIDERS as $provider) {
            $data[$provider] = (int) ($linked[$provider] ?? 0);
        }

        return response()->json($data);
    }
}
