<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auth\Role\Role;
use App\Models\Auth\User\User;
use App\Support\Access;
use App\Support\Audit;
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
    public function index(Request $request): View
    {
        $search = trim((string) $request->string('q'));

        $roles = Role::query()
            ->withCount('users')
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', '%'.addcslashes($search, '%_\\').'%')
                ->orWhere('description', 'like', '%'.addcslashes($search, '%_\\').'%')))
            ->orderByRaw("CASE WHEN name = 'administrator' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();

        return view('admin.roles.index', ['roles' => $roles, 'search' => $search]);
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
        $access = app(Access::class);
        $areas = (array) config('permissions.areas', []);
        $grantable = RoleAssignment::grantable($actor);

        /** @var array<string, string> $list */
        $list = config('permissions.list');
        $permissions = collect($list)
            ->map(fn (string $label, string $permission) => [
                'key' => $permission,
                'label' => __($label),
                'area' => in_array($permission, $areas, true),
                'needs_plan' => $access->needsEntitlement($permission),
                'grantable' => in_array($permission, $grantable, true),
            ])
            ->values();

        return view('admin.roles.form', [
            'role' => $role,
            'groups' => [
                'areas' => $permissions->where('area', true)->values(),
                'administration' => $permissions->where('area', false)->values(),
            ],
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
