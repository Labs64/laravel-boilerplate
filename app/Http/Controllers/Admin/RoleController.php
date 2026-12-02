<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auth\Role\Role;
use App\Models\Auth\User\User;
use App\Support\Audit;
use App\Support\Permissions;
use App\Support\RoleAssignment;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Roles: what each is for, the permissions it grants (some of which also need
 * a licence, see config/permissions.php) and the people who have it. A user may
 * have several roles; their permissions add up.
 */
class RoleController extends Controller
{
    public function __construct(private Permissions $permissions) {}

    /** The filters of the role list: what an administrator looks for among many roles. */
    private const FILTERS = ['sensitive', 'plan', 'unused', 'empty', 'built_in'];

    public function index(Request $request): View
    {
        $search = trim((string) $request->string('q'));
        $permission = $request->string('permission')->toString();
        abort_if($permission !== '' && ! $this->permissions->exists($permission), 404);
        $show = in_array($request->string('show')->toString(), self::FILTERS, true) ? $request->string('show')->toString() : null;
        $sort = $request->string('sort')->toString() === 'people' ? 'people' : 'name';

        $rows = Role::query()
            ->withCount('users')
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', '%'.addcslashes($search, '%_\\').'%')
                ->orWhere('description', 'like', '%'.addcslashes($search, '%_\\').'%')))
            ->orderBy('name')
            ->get()
            // Permissions are stored as JSON, which each database queries differently.
            ->when($permission !== '', fn ($roles) => $roles->filter(fn (Role $role) => $role->name === 'administrator' || in_array($permission, $role->permissions ?? [], true)))
            ->map(function (Role $role) {
                $granted = $role->name === 'administrator' ? array_keys($this->permissions->list()) : ($role->permissions ?? []);

                return [
                    'role' => $role,
                    'administrator' => $role->name === 'administrator',
                    'summary' => $role->name === 'administrator' ? [] : $this->permissions->summarize($granted),
                    'sensitive' => array_values(array_filter($granted, fn (string $key) => $this->permissions->isSensitive($key))),
                    'plan' => $role->name !== 'administrator' && array_filter($granted, fn (string $key) => $this->permissions->needsPlan($key)) !== [],
                    'unused' => ! $role->isProtected() && $role->users_count === 0,
                    'empty' => $role->name !== 'administrator' && $granted === [],
                    'built_in' => $role->isProtected(),
                ];
            });

        $counts = collect(self::FILTERS)->mapWithKeys(fn (string $filter) => [$filter => $rows->filter(fn (array $row) => (bool) $row[$filter])->count()]);

        if ($show !== null) {
            $rows = $rows->filter(fn (array $row) => (bool) $row[$show]);
        }

        $rows = $rows
            ->sortBy([
                fn (array $a, array $b) => $b['administrator'] <=> $a['administrator'],
                $sort === 'people'
                    ? fn (array $a, array $b) => $b['role']->users_count <=> $a['role']->users_count ?: strcmp($a['role']->name, $b['role']->name)
                    : fn (array $a, array $b) => strcmp($a['role']->name, $b['role']->name),
            ])
            ->values();

        return view('admin.roles.index', [
            'rows' => $rows,
            'search' => $search,
            'show' => $show,
            'sort' => $sort,
            'counts' => $counts,
            'filters' => self::FILTERS,
            'permission' => $permission !== '' ? $this->permissions->label($permission) : null,
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($request, new Role);
    }

    public function store(Request $request): RedirectResponse
    {
        $role = new Role;
        $this->save($request, $role);

        return redirect()->route('admin.roles.edit', $role)->withFlashSuccess(__('views.admin.roles.created', ['name' => $role->name]));
    }

    public function edit(Request $request, Role $role): View
    {
        return $this->form($request, $role);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $this->save($request, $role);

        return redirect()->route('admin.roles.edit', $role)->withFlashSuccess(__('views.admin.roles.saved'));
    }

    /** A new role with the same description and the permissions the actor may give. */
    public function duplicate(Request $request, Role $role): RedirectResponse
    {
        abort_if($role->name === 'administrator', 403);

        $base = __('views.admin.roles.copy_name', ['name' => $role->name]);
        $name = $base;
        for ($n = 2; Role::where('name', $name)->exists(); $n++) {
            $name = "{$base} {$n}";
        }

        $copy = Role::create(['name' => Str::limit($name, 191, ''), 'description' => $role->description]);
        $copy->forceFill(['permissions' => array_values(array_intersect($role->permissions ?? [], RoleAssignment::grantable($request->user())))])->save();

        return redirect()->route('admin.roles.edit', $copy)->withFlashSuccess(__('views.admin.roles.duplicated', ['name' => $role->name]));
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($role->isProtected()) {
            return redirect()->route('admin.roles.index')->withFlashDanger(__('views.admin.roles.protected'));
        }

        $role->users()->detach();
        $role->delete();

        return redirect()->route('admin.roles.index')->withFlashSuccess(__('views.admin.roles.deleted', ['name' => $role->name]));
    }

    /** Gives the role to the people whose addresses were entered, one or many. */
    public function addMembers(Request $request, Role $role): RedirectResponse
    {
        $actor = $request->user();
        abort_unless(RoleAssignment::mayHandOut($actor, $role), 403);

        $request->validate(['emails' => ['required', 'string', 'max:20000']]);

        $emails = collect(preg_split('/[\s,;]+/', (string) $request->input('emails')))
            ->map(fn (string $email) => Str::lower(trim($email)))
            ->filter()
            ->unique();

        $added = 0;
        $unknown = [];
        $refused = [];

        foreach ($emails as $email) {
            $user = User::whereEmailIs($email)->first();

            if (! $user) {
                $unknown[] = $email;
            } elseif (! RoleAssignment::mayAssign($actor, $role, $user)) {
                $refused[] = $email;
            } elseif (! $user->roles->contains($role)) {
                $user->roles()->attach($role);
                Audit::log('users.updated', $user, ['roles_added' => [$role->name]]);
                $added++;
            }
        }

        $redirect = redirect()->to(route('admin.roles.edit', $role).'#members')
            ->withFlashSuccess(trans_choice('views.admin.roles.members.added', $added));

        $warnings = array_filter([
            $unknown ? __('views.admin.roles.members.unknown', ['emails' => implode(', ', $unknown)]) : null,
            $refused ? __('views.admin.roles.members.refused', ['emails' => implode(', ', $refused)]) : null,
        ]);

        return $warnings ? $redirect->withFlashWarning(implode(' ', $warnings)) : $redirect;
    }

    public function removeMember(Request $request, Role $role, User $user): RedirectResponse
    {
        abort_unless(RoleAssignment::mayAssign($request->user(), $role, $user), 403);

        if ($user->roles()->detach($role)) {
            Audit::log('users.updated', $user, ['roles_removed' => [$role->name]]);
        }

        return redirect()->to(route('admin.roles.edit', $role).'#members')
            ->withFlashSuccess(__('views.admin.roles.members.removed', ['name' => $user->name]));
    }

    private function form(Request $request, Role $role): View
    {
        $actor = $request->user();
        $grantable = RoleAssignment::grantable($actor);
        $granted = $role->name === 'administrator' ? array_keys($this->permissions->list()) : (array) old('permissions', $role->permissions ?? []);
        $groups = $this->permissions->groups();

        // With few permissions every group is open; with many, those the role uses.
        $openAll = array_sum(array_map(fn (array $group) => count($group['permissions']), $groups)) <= 24;

        foreach ($groups as &$group) {
            foreach ($group['permissions'] as &$permission) {
                $permission['grantable'] = in_array($permission['key'], $grantable, true);
                $permission['granted'] = in_array($permission['key'], $granted, true);
            }
            unset($permission);
            $held = array_column(array_filter($group['permissions'], fn (array $permission) => $permission['granted']), 'key');
            $group['granted'] = count($held);
            $group['level'] = $held === [] ? 'none' : ($this->permissions->levelOf($group, $held) ?? 'custom');
            $group['open'] = $openAll || $held !== [];
        }
        unset($group);

        return view('admin.roles.form', [
            'role' => $role,
            'groups' => $groups,
            'total' => count($this->permissions->list()),
            'grantedCount' => count(array_intersect($granted, array_keys($this->permissions->list()))),
            'members' => $role->exists ? $role->users()->orderBy('name')->get() : new Collection,
            'mayHandOut' => $role->exists && RoleAssignment::mayHandOut($actor, $role),
            'actor' => $actor,
        ]);
    }

    private function save(Request $request, Role $role): void
    {
        $request->validate([
            'name' => array_filter([
                'required', 'string', 'max:191',
                Rule::unique('roles', 'name')->ignore($role->getKey()),
                // The application looks these up by name.
                $role->exists && $role->isProtected() ? function (string $attribute, mixed $value, Closure $fail) use ($role) {
                    if ($value !== $role->name) {
                        $fail(__('views.admin.roles.protected_rename'));
                    }
                } : null,
            ]),
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['string', Rule::in(array_keys(config('permissions.list')))],
        ]);

        $role->fill($request->only('name', 'description'));

        // The administrator role has every permission; the others get what is
        // ticked, as far as the actor may give it, and keep what the actor
        // could not take away.
        if ($role->name !== 'administrator') {
            $grantable = RoleAssignment::grantable($request->user());
            $ticked = array_intersect((array) $request->input('permissions', []), $grantable);
            $kept = array_diff($role->permissions ?? [], $grantable);
            $role->permissions = array_values(array_intersect(array_keys(config('permissions.list')), [...$ticked, ...$kept]));
        }

        $role->save();
    }
}
