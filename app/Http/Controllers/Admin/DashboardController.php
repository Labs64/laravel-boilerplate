<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auth\User\User;
use App\Support\LogStats;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $counts = [
            'users' => DB::table('users')->count(),
            'users_unconfirmed' => DB::table('users')->where('confirmed', false)->count(),
            'users_inactive' => DB::table('users')->where('active', false)->count(),
            'protected_pages' => collect(Route::getRoutes()->getRoutes())
                ->flatMap(fn ($route) => $route->middleware())
                ->filter(fn ($middleware) => str_contains($middleware, 'protection'))
                ->count(),
        ];

        return view('admin.dashboard', ['counts' => $counts]);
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

    public function getRegistrationChartData(): JsonResponse
    {
        $data = ['registration_form' => User::whereDoesntHave('providers')->count()];

        foreach (['google', 'facebook', 'twitter'] as $provider) {
            $data[$provider] = User::whereHas('providers', fn ($query) => $query->where('provider', $provider))->count();
        }

        return response()->json($data);
    }
}
