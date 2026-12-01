<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

/** The audit trail: who changed users, roles and licences. */
class ActivityController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('q')->toString());
        $log = $request->string('log')->toString();

        $properties = DB::getDriverName() === 'pgsql' ? 'properties::text' : 'CAST(properties AS CHAR)';

        $activities = Activity::query()
            ->with(['causer', 'subject'])
            ->when($log !== '', fn ($query) => $query->where('log_name', $log))
            ->when($search !== '', function ($query) use ($search, $properties) {
                $like = '%'.addcslashes($search, '%_\\').'%';

                $query->where(fn ($query) => $query->where('description', 'like', $like)->orWhereRaw("{$properties} like ?", [$like]));
            })
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.activity', [
            'activities' => $activities,
            'logs' => Activity::query()->distinct()->orderBy('log_name')->pluck('log_name'),
            'log' => $log,
            'search' => $search,
        ]);
    }
}
