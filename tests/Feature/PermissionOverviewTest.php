<?php

namespace Tests\Feature;

use App\Models\Auth\Role\Role;
use App\Support\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

/**
 * With many roles and many permissions, nobody reads a matrix: the permissions
 * screen answers "who can do this?", compares a few roles within one group, and
 * reviews what looks wrong. Roles are edited on their own page.
 */
class PermissionOverviewTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    private function role(string $name, array $permissions): Role
    {
        $role = Role::create(['name' => $name]);
        $role->forceFill(['permissions' => $permissions])->save();

        return $role;
    }

    public function test_every_permission_belongs_to_exactly_one_group_with_a_known_level(): void
    {
        $grouped = collect(config('permissions.groups'))->flatMap(fn (array $group) => array_keys($group['permissions']));

        $this->assertEqualsCanonicalizing(array_keys(config('permissions.list')), $grouped->all());
        $this->assertSame($grouped->count(), $grouped->unique()->count());
        $this->assertEmpty(collect(config('permissions.groups'))->flatMap(fn (array $group) => $group['permissions'])->diff(Permissions::LEVELS));
        $this->assertEmpty(array_diff(config('permissions.sensitive'), array_keys(config('permissions.list'))));
    }

    public function test_a_permission_added_without_a_group_still_shows_up(): void
    {
        // Keys hold dots, so the list is replaced as a whole.
        config(['permissions.list' => config('permissions.list') + ['reports.view' => 'permissions.reports.view']]);

        $other = collect(app(Permissions::class)->groups())->firstWhere('key', 'other');

        $this->assertSame(['reports.view'], array_column($other['permissions'], 'key'));
    }

    public function test_who_can_lists_the_roles_and_the_people_that_hold_a_permission(): void
    {
        $this->role('support', ['admin.access', 'users.manage']);
        $this->role('writers', ['announcements.manage']);
        $this->createUser(['email' => 'helper@example.com'], ['support']);

        $this->actingAs($this->createAdmin())->get(route('admin.permissions', ['permission' => 'users.manage']))
            ->assertOk()
            ->assertSee(__('permissions.users.manage'))
            ->assertSee('href="'.route('admin.roles.edit', Role::where('name', 'support')->first()).'"', false)
            ->assertDontSee('href="'.route('admin.roles.edit', Role::where('name', 'writers')->first()).'"', false)
            ->assertSee('helper@example.com')
            ->assertSee(__('views.admin.permissions.sensitive'));
    }

    public function test_who_can_counts_the_people_whose_plan_is_valid(): void
    {
        $this->cacheValidation($this->createUser(), true);
        $this->cacheValidation($this->createUser(), false);

        $this->actingAs($this->createAdmin())->get(route('admin.permissions', ['permission' => 'members.view']))
            ->assertOk()
            ->assertSee(__('views.admin.permissions.who.plan', ['valid' => 1, 'count' => 2]));
    }

    public function test_an_unknown_permission_is_not_found(): void
    {
        $this->actingAs($this->createAdmin())->get(route('admin.permissions', ['permission' => 'made.up']))->assertNotFound();
    }

    public function test_compare_marks_the_permissions_where_roles_differ(): void
    {
        $a = $this->role('reader', ['activity.view']);
        $b = $this->role('auditor', ['activity.view', 'logs.view']);

        $this->actingAs($this->createAdmin())
            ->get(route('admin.permissions.compare', ['roles' => [$a->id, $b->id], 'group' => 'monitoring']))
            ->assertOk()
            ->assertSee('data-differs="logs.view"', false)
            ->assertDontSee('data-differs="activity.view"', false);

        $this->get(route('admin.permissions.compare', ['roles' => [$a->id, $b->id], 'group' => 'monitoring', 'differences' => 1]))
            ->assertSee('data-permission="logs.view"', false)
            ->assertDontSee('data-permission="activity.view"', false);
    }

    public function test_the_review_finds_what_looks_wrong(): void
    {
        $this->role('nobody-here', ['admin.access']);
        $this->role('empty', []);
        $this->role('twin-a', ['admin.access', 'users.manage', 'activity.view']);
        $this->role('twin-b', ['admin.access', 'users.manage', 'activity.view', 'logs.view']);
        $this->createUser(['email' => 'twin@example.com'], ['twin-a']);
        $this->createUser([], ['twin-b']);
        $this->createUser([], ['empty']);

        $this->actingAs($this->createAdmin())->get(route('admin.permissions.review'))
            ->assertOk()
            ->assertSee('data-finding="unused" data-role="nobody-here"', false)
            ->assertSee('data-finding="empty" data-role="empty"', false)
            ->assertSee('data-finding="alike" data-roles="twin-a,twin-b"', false)
            ->assertSee('data-finding="sensitive" data-user="twin@example.com"', false)
            ->assertSee('data-finding="ungranted" data-permission="membership.manage"', false);
    }

    public function test_marking_the_review_logs_it_and_starts_a_new_list_of_changes(): void
    {
        $admin = $this->createAdmin();
        $this->actingAs($admin);
        $this->role('editor', ['announcements.manage']);

        $this->get(route('admin.permissions.review'))->assertSee('data-change="roles.created"', false);

        $this->post(route('admin.permissions.reviewed'))->assertRedirect(route('admin.permissions.review'));
        $this->assertSame('access.reviewed', Activity::query()->latest('id')->first()->event);

        $this->travel(1)->minute();
        $this->get(route('admin.permissions.review'))
            ->assertDontSee('data-change="roles.created"', false)
            ->assertSee(__('views.admin.permissions.review.reviewed_by', ['name' => $admin->name, 'when' => now()->subMinute()->diffForHumans()]));
    }

    public function test_the_export_has_a_row_per_role_and_a_column_per_permission(): void
    {
        $this->role('=cmd|calc', ['users.manage']);

        $response = $this->actingAs($this->createAdmin())->get(route('admin.permissions.export'))->assertOk();
        $rows = array_map(fn (string $line) => str_getcsv($line, ',', '"', ''), array_filter(explode("\n", $response->streamedContent())));

        $this->assertSame(['role', 'description', 'people', ...array_keys(config('permissions.list'))], $rows[0]);
        $row = collect($rows)->first(fn (array $row) => str_contains($row[0], 'cmd'));
        // A spreadsheet must not run it as a formula.
        $this->assertSame("'=cmd|calc", $row[0]);
        $this->assertSame('yes', $row[3 + array_search('users.manage', array_keys(config('permissions.list')), true)]);
    }

    public function test_the_role_list_sums_up_by_group_and_filters_by_permission(): void
    {
        $this->role('auditor', ['activity.view', 'logs.view']);
        $this->role('writer', ['announcements.manage']);

        $this->actingAs($this->createAdmin())->get(route('admin.roles.index'))
            ->assertSee(__('permissions.groups.monitoring'))
            ->assertSee(__('permissions.levels.view'));

        $this->get(route('admin.roles.index', ['permission' => 'logs.view']))
            ->assertSee('auditor')
            ->assertDontSee('>writer<', false);
    }

    public function test_the_role_editor_groups_permissions_with_levels(): void
    {
        $role = $this->role('auditor', ['activity.view']);

        $this->actingAs($this->createAdmin())->get(route('admin.roles.edit', $role))
            ->assertOk()
            ->assertSee('data-perm-group="monitoring"', false)
            ->assertSee('data-level="view"', false)
            ->assertSee('data-sensitive', false)
            ->assertSee(__('permissions.groups.monitoring'));
    }

    public function test_the_role_list_filters_by_risk_and_sorts_by_people(): void
    {
        $this->role('keepers', ['users.manage']);
        $this->role('idle', ['activity.view']);
        $this->role('crowd', ['activity.view']);
        $this->createUser([], ['crowd']);
        $this->createUser([], ['crowd']);

        $this->actingAs($this->createAdmin());

        $this->get(route('admin.roles.index', ['show' => 'sensitive']))
            ->assertSee('data-role-row="keepers"', false)
            ->assertDontSee('data-role-row="idle"', false);
        $this->get(route('admin.roles.index', ['show' => 'unused']))
            ->assertSee('data-role-row="idle"', false)
            ->assertDontSee('data-role-row="crowd"', false);
        $this->get(route('admin.roles.index', ['sort' => 'people']))
            ->assertSeeInOrder(['data-role-row="crowd"', 'data-role-row="idle"'], false);
    }
}
