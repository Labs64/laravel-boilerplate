<?php

namespace Tests\Feature;

use App\Models\Auth\Role\Role;
use App\Models\Auth\User\User;
use App\Models\CustomPermission;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class CustomPermissionsTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    public function test_an_administrator_adds_a_permission_that_a_role_can_grant(): void
    {
        $this->actingAs($this->createAdmin())
            ->post(route('admin.permissions.custom.store'), ['key' => 'reports.view', 'label' => 'See the sales reports', 'group' => 'dashboard', 'level' => 'view'])
            ->assertRedirect(route('admin.permissions.custom'));

        $role = Role::create(['name' => 'sales']);
        $this->put(route('admin.roles.update', $role), ['name' => 'sales', 'permissions' => ['reports.view']])->assertRedirect();

        $seller = $this->createUser([], ['sales']);

        $this->assertSame(['reports.view'], $role->fresh()->permissions);
        $this->assertTrue($seller->hasPermission('reports.view'));
        $this->assertTrue(Gate::forUser($seller)->allows('reports.view'));
        $this->assertFalse(Gate::forUser($this->createUser())->allows('reports.view'));
        $this->get(route('admin.permissions', ['permission' => 'reports.view']))->assertOk()->assertSee('See the sales reports');
        $this->get(route('admin.roles.edit', $role))->assertOk()->assertSee('See the sales reports');
    }

    public function test_a_key_must_be_new_and_look_like_the_built_in_ones(): void
    {
        $this->actingAs($this->createAdmin());

        foreach (['users.manage', 'Reports', 'reports', 'reports view', 'reports.'] as $key) {
            $this->post(route('admin.permissions.custom.store'), ['key' => $key, 'label' => 'x', 'level' => 'view'])
                ->assertSessionHasErrors('key');
        }

        $this->assertSame(0, CustomPermission::count());
    }

    public function test_a_deleted_permission_is_taken_from_every_role(): void
    {
        $this->actingAs($this->createAdmin());
        $permission = CustomPermission::create(['key' => 'reports.view', 'label' => 'Reports', 'level' => 'view']);
        $role = Role::create(['name' => 'sales']);
        $role->permissions = ['reports.view', 'activity.view'];
        $role->save();

        $this->delete(route('admin.permissions.custom.destroy', $permission))->assertRedirect();

        $this->assertSame(['activity.view'], $role->fresh()->permissions);
        $this->assertDatabaseMissing('custom_permissions', ['key' => 'reports.view']);
    }

    public function test_only_those_who_manage_roles_add_permissions(): void
    {
        $this->actingAs($this->createUserWithPermissions(['users.manage']))
            ->post(route('admin.permissions.custom.store'), ['key' => 'reports.view', 'label' => 'x', 'level' => 'view'])
            ->assertForbidden();
        $this->get(route('admin.permissions.custom'))->assertForbidden();
    }

    public function test_the_sample_data_has_an_administrator_a_manager_and_a_member(): void
    {
        $this->seed(DatabaseSeeder::class);

        $manager = User::whereEmailIs('manager.laravel@local.local')->firstOrFail();
        $member = User::whereEmailIs('demo.laravel@local.local')->firstOrFail();

        $this->actingAs($manager)->get('/admin/users')->assertOk();
        $this->get('/admin/roles')->assertForbidden();
        $this->get('/admin/log-viewer')->assertForbidden();
        $this->actingAs($member)->get('/admin')->assertForbidden();
        $this->get(route('announcements'))->assertOk();
    }

    public function test_the_application_boots_without_a_database(): void
    {
        config(['database.connections.missing' => ['driver' => 'sqlite', 'database' => '/nonexistent/database.sqlite']]);
        $default = config('database.default');
        config(['database.default' => 'missing']);
        Cache::forget('custom-permissions');

        CustomPermission::merge();

        config(['database.default' => $default]);

        $this->assertFalse(Cache::has('custom-permissions'));
    }
}
