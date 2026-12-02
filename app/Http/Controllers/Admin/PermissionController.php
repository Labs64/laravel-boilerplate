<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auth\Role\Role;
use App\Support\Access;
use App\Support\AccessReview;
use App\Support\Audit;
use App\Support\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * An overview of who may do what, built for many roles and many permissions:
 * "who can do this?", a comparison of a few roles within a group, a review of
 * what looks wrong, and the whole table as CSV. Roles are edited on their page.
 */
class PermissionController extends Controller
{
    public function __construct(private Permissions $permissions, private AccessReview $review) {}

    /** Who can do X: the roles that grant it, the people it reaches and their plans. */
    public function index(Request $request, Access $access): View
    {
        $permission = $request->string('permission')->toString();
        abort_if($permission !== '' && ! $this->permissions->exists($permission), 404);

        $answer = null;

        if ($permission !== '') {
            $roles = $this->review->rolesGranting($permission);
            $module = $access->module($permission);
            $people = $this->review->peopleWith($roles->modelKeys());

            $answer = [
                'key' => $permission,
                'label' => $this->permissions->label($permission),
                'sensitive' => $this->permissions->isSensitive($permission),
                'area' => $this->permissions->isArea($permission),
                'module' => $module,
                'roles' => $roles,
                'people' => $people['people'],
                'count' => $people['count'],
                'valid' => $module ? $this->review->validPlans($roles->modelKeys(), $module) : null,
            ];
        }

        return view('admin.permissions.who', [
            'groups' => $this->permissions->groups(),
            'counts' => $this->review->grantCounts(),
            'answer' => $answer,
            'administrators' => $this->review->administratorCount(),
            'sensitive' => array_values(array_filter(array_keys($this->permissions->list()), fn (string $key) => $this->permissions->isSensitive($key))),
        ]);
    }

    /** A few roles side by side, for one group or all of them. */
    public function compare(Request $request): View
    {
        $roles = $this->review->roles();
        $chosen = collect((array) $request->input('roles', []))->map(fn ($id) => (int) $id)->filter()->unique()->take(6);

        // Roles were chosen (perhaps all removed again), or the four with the most people.
        $selected = $request->has('roles')
            ? $roles->whereIn('id', $chosen->all())->values()
            : $roles->where('name', '!=', 'administrator')->sortByDesc('users_count')->take(4)->values();

        $groups = $this->permissions->groups();
        $group = $request->string('group')->toString() ?: 'all';
        $shown = $group === 'all' ? $groups : array_values(array_filter($groups, fn (array $item) => $item['key'] === $group));
        abort_if($shown === [], 404);

        $grants = fn (Role $role, string $permission) => $role->name === 'administrator' || in_array($permission, $role->permissions ?? [], true);
        $differences = $request->boolean('differences');

        $rows = [];
        foreach ($shown as $item) {
            foreach ($item['permissions'] as $permission) {
                $cells = $selected->map(fn (Role $role) => $grants($role, $permission['key']))->all();
                $differs = count(array_unique($cells)) > 1;

                if (! $differences || $differs) {
                    $rows[] = ['group' => $item['label'], 'permission' => $permission, 'cells' => $cells, 'differs' => $differs];
                }
            }
        }

        return view('admin.permissions.compare', [
            'roles' => $roles,
            'selected' => $selected,
            'groups' => $groups,
            'group' => $group,
            'rows' => $rows,
            'differences' => $differences,
        ]);
    }

    public function review(Access $access): View
    {
        $plans = collect($this->permissions->list())
            ->keys()
            ->filter(fn (string $permission) => $this->permissions->needsPlan($permission))
            ->map(function (string $permission) use ($access) {
                $roles = $this->review->rolesGranting($permission)->modelKeys();
                $module = (string) $access->module($permission);

                return [
                    'key' => $permission,
                    'label' => $this->permissions->label($permission),
                    'count' => $this->review->peopleWith($roles, 0)['count'],
                    'valid' => $module !== '' ? $this->review->validPlans($roles, $module) : 0,
                ];
            })
            ->values();

        return view('admin.permissions.review', [
            'unused' => $this->review->unused(),
            'empty' => $this->review->empty(),
            'alike' => $this->review->alike(),
            'sensitive' => $this->review->sensitiveHolders(),
            'ungranted' => $this->review->ungranted(),
            'plans' => $plans,
            'changes' => $this->review->changes(),
            'last' => $this->review->lastReview(),
            'administrators' => $this->review->administratorCount(),
        ]);
    }

    /** Notes in the audit trail that access was reviewed; the list of changes starts again. */
    public function reviewed(): RedirectResponse
    {
        Audit::log('access.reviewed');

        return redirect()->route('admin.permissions.review')->withFlashSuccess(__('views.admin.permissions.review.marked'));
    }

    /** Every role and every permission, for a spreadsheet or an auditor. */
    public function export(): StreamedResponse
    {
        $keys = array_keys($this->permissions->list());
        $roles = $this->review->roles();

        // A cell that starts like a formula is shown as text by spreadsheets.
        $cell = fn (?string $value) => preg_match('/^[=+\-@\t\r]/', (string) $value) ? "'".$value : (string) $value;

        return response()->streamDownload(function () use ($keys, $roles, $cell) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['role', 'description', 'people', ...$keys], ',', '"', '');

            foreach ($roles as $role) {
                fputcsv($out, [
                    $cell($role->name),
                    $cell($role->description),
                    $role->users_count,
                    ...array_map(fn (string $key) => $role->name === 'administrator' || in_array($key, $role->permissions ?? [], true) ? 'yes' : '', $keys),
                ], ',', '"', '');
            }

            fclose($out);
        }, 'roles-and-permissions-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
