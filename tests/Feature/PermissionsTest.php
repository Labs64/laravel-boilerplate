<?php

namespace Tests\Feature;

use App\Models\Auth\Role\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class PermissionsTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    public function test_administrators_have_every_permission(): void
    {
        $admin = $this->createAdmin();

        foreach (array_keys(config('permissions.list')) as $permission) {
            $this->assertTrue($admin->hasPermission($permission), $permission);
            $this->assertTrue(Gate::forUser($admin)->allows($permission), $permission);
        }
    }

    public function test_a_role_without_permissions_grants_nothing(): void
    {
        $user = $this->createUser([], ['plain']);

        foreach (array_keys(config('permissions.list')) as $permission) {
            $this->assertFalse($user->hasPermission($permission), $permission);
        }
    }

    public function test_the_matrix_lists_the_areas_of_the_application_before_the_administration(): void
    {
        $this->actingAs($this->createAdmin())->get(route('admin.permissions'))
            ->assertOk()
            ->assertSeeInOrder([
                __('views.admin.permissions.areas'),
                __('permissions.announcements.view'),
                __('views.admin.permissions.administration'),
                __('permissions.admin.access'),
            ]);
    }

    public function test_an_administration_permission_without_admin_access_is_saved_with_a_warning(): void
    {
        $role = Role::create(['name' => 'editors']);

        $this->actingAs($this->createAdmin())
            ->put(route('admin.permissions.update'), ['permissions' => [$role->id => ['announcements.manage']]])
            ->assertRedirect(route('admin.permissions'))
            ->assertSessionHas('flash_warning', __('views.admin.permissions.needs_admin_access', ['roles' => 'editors', 'permission' => __('permissions.admin.access')]));

        // Saved as ticked, but it opens nothing until the role may enter the admin area.
        $this->assertSame(['announcements.manage'], $role->fresh()->permissions);
        $editor = $this->createUser([], ['editors']);
        $this->actingAs($editor)->get('/admin/announcements')->assertForbidden();

        $this->actingAs($this->createAdmin())
            ->put(route('admin.permissions.update'), ['permissions' => [$role->id => ['admin.access', 'announcements.manage']]])
            ->assertSessionMissing('flash_warning');
        $this->actingAs($editor->fresh())->get('/admin/announcements')->assertOk();
    }

    public function test_the_matrix_says_that_administration_needs_admin_access(): void
    {
        $this->actingAs($this->createAdmin())->get(route('admin.permissions'))
            ->assertSee(__('views.admin.permissions.administration_note', ['permission' => __('permissions.admin.access')]));
    }

    public function test_the_admin_area_needs_its_own_permission(): void
    {
        $this->actingAs($this->createUserWithPermissions(['users.manage']))->get('/admin/users')->assertForbidden();
        $this->get('/admin')->assertForbidden();

        $this->actingAs($this->createUserWithPermissions(['admin.access']))->get('/admin')->assertOk();
    }

    public function test_each_screen_needs_its_permission(): void
    {
        $screens = [
            'users.manage' => ['/admin/users', '/admin/users/create', '/admin/users/restore'],
            'roles.manage' => ['/admin/roles', '/admin/permissions'],
            'membership.manage' => ['/admin/membership'],
        ];

        foreach ($screens as $permission => $pages) {
            $user = $this->createUserWithPermissions(['admin.access', $permission]);

            foreach ($screens as $other => $otherPages) {
                foreach ($otherPages as $page) {
                    $response = $this->actingAs($user)->get($page);

                    $other === $permission
                        ? $response->assertOk()
                        : $response->assertForbidden();
                }
            }
        }
    }

    public function test_the_log_viewer_needs_its_permission(): void
    {
        $this->actingAs($this->createUserWithPermissions(['admin.access']))->get('/admin/log-viewer')->assertForbidden();

        $this->actingAs($this->createUserWithPermissions(['admin.access', 'logs.view']))->get('/admin/log-viewer')->assertOk();
    }

    public function test_the_menu_shows_only_what_the_user_may_open(): void
    {
        $this->actingAs($this->createUserWithPermissions(['admin.access', 'users.manage']))
            ->get('/admin')
            ->assertOk()
            ->assertSee(route('admin.users'), false)
            ->assertDontSee(route('admin.roles.index'), false)
            ->assertDontSee(route('admin.membership'), false)
            ->assertDontSee(route('admin.permissions'), false);
    }

    public function test_the_matrix_lists_roles_and_permissions(): void
    {
        Role::create(['name' => 'editor']);

        $this->actingAs($this->createAdmin())->get('/admin/permissions')
            ->assertOk()
            ->assertSee('editor')
            ->assertSee(__('permissions.admin.access'))
            ->assertSee(__('permissions.users.manage'));
    }

    public function test_the_matrix_saves_the_permissions_of_roles(): void
    {
        $editor = Role::create(['name' => 'editor']);
        $other = Role::create(['name' => 'support']);
        $other->forceFill(['permissions' => ['logs.view']])->save();

        $this->actingAs($this->createAdmin())
            ->put('/admin/permissions', ['permissions' => [$editor->id => ['admin.access', 'users.manage']]])
            ->assertRedirect(route('admin.permissions'));

        $this->assertSame(['admin.access', 'users.manage'], $editor->fresh()->permissions);
        // A role with no box ticked loses its permissions.
        $this->assertSame([], $other->fresh()->permissions);
    }

    public function test_the_administrator_role_cannot_be_changed(): void
    {
        $administrator = Role::firstOrCreate(['name' => 'administrator']);

        $this->actingAs($this->createAdmin())
            ->put('/admin/permissions', ['permissions' => [$administrator->id => ['logs.view']]])
            ->assertRedirect();

        $this->assertNull($administrator->fresh()->permissions);
    }

    public function test_the_matrix_accepts_only_known_permissions(): void
    {
        $editor = Role::create(['name' => 'editor']);

        $this->actingAs($this->createAdmin())
            ->from('/admin/permissions')
            ->put('/admin/permissions', ['permissions' => [$editor->id => ['everything']]])
            ->assertRedirect('/admin/permissions')
            ->assertSessionHasErrors();

        $this->assertNull($editor->fresh()->permissions);
    }

    public function test_only_those_who_manage_roles_change_permissions(): void
    {
        $editor = Role::create(['name' => 'editor']);

        $this->actingAs($this->createUserWithPermissions(['admin.access', 'users.manage']))
            ->put('/admin/permissions', ['permissions' => [$editor->id => ['roles.manage']]])
            ->assertForbidden();

        $this->assertNull($editor->fresh()->permissions);
    }

    public function test_someone_who_manages_users_cannot_take_over_an_administrator(): void
    {
        $delegate = $this->createUserWithPermissions(['admin.access', 'users.manage']);
        $admin = $this->createAdmin();
        $this->actingAs($delegate);

        $this->get("/admin/users/{$admin->id}/edit")->assertForbidden();
        $this->put("/admin/users/{$admin->id}", ['name' => 'X', 'email' => $admin->email, 'password' => 'a-new-password-1', 'password_confirmation' => 'a-new-password-1'])->assertForbidden();
        $this->delete("/admin/users/{$admin->id}/destroy")->assertForbidden();

        $this->assertNotSame('X', $admin->fresh()->name);
    }

    public function test_someone_who_manages_users_cannot_hand_out_the_administrator_role(): void
    {
        $delegate = $this->createUserWithPermissions(['admin.access', 'users.manage']);
        $user = $this->createUser(['email' => 'plain@example.com']);
        $administrator = Role::firstOrCreate(['name' => 'administrator']);
        $authenticated = Role::firstOrCreate(['name' => 'authenticated']);

        $this->actingAs($delegate)
            ->put("/admin/users/{$user->id}", ['name' => $user->name, 'email' => $user->email, 'roles' => [$administrator->id, $authenticated->id]])
            ->assertRedirect();

        $this->assertFalse($user->fresh()->hasRole('administrator'));
        $this->assertTrue($user->fresh()->hasRole('authenticated'));
    }

    private function roleWith(array $permissions, string $name = 'custom'): Role
    {
        $role = Role::create(['name' => $name]);
        $role->forceFill(['permissions' => $permissions])->save();

        return $role;
    }

    public function test_a_user_manager_hands_out_only_roles_they_could_have_themselves(): void
    {
        $delegate = $this->createUserWithPermissions(['admin.access', 'users.manage']);
        $user = $this->createUser();
        $same = $this->roleWith(['users.manage'], 'same');
        $more = $this->roleWith(['users.manage', 'roles.manage'], 'more');

        $this->actingAs($delegate)
            ->put("/admin/users/{$user->id}", ['name' => $user->name, 'email' => $user->email, 'roles' => [$same->id, $more->id]])
            ->assertRedirect();

        $this->assertTrue($user->fresh()->hasRole('same'));
        $this->assertFalse($user->fresh()->hasRole('more'));
    }

    public function test_roles_the_user_manager_may_not_hand_out_stay_on_the_user(): void
    {
        $delegate = $this->createUserWithPermissions(['admin.access', 'users.manage']);
        $user = $this->createUser();
        $more = $this->roleWith(['users.manage', 'logs.view'], 'more');
        $user->roles()->attach($more);

        $this->actingAs($delegate)
            ->put("/admin/users/{$user->id}", ['name' => $user->name, 'email' => $user->email, 'roles' => []])
            ->assertForbidden();

        $this->assertTrue($user->fresh()->hasRole('more'));
    }

    public function test_a_user_manager_cannot_edit_someone_with_more_permissions(): void
    {
        $delegate = $this->createUserWithPermissions(['admin.access', 'users.manage']);
        $stronger = $this->createUserWithPermissions(['roles.manage']);
        $this->actingAs($delegate);

        $this->get("/admin/users/{$stronger->id}/edit")->assertForbidden();
        $this->delete("/admin/users/{$stronger->id}/destroy")->assertForbidden();
        $this->assertNotNull($stronger->fresh());
    }

    public function test_a_user_manager_cannot_change_their_own_roles(): void
    {
        $delegate = $this->createUserWithPermissions(['admin.access', 'users.manage']);
        $same = $this->roleWith(['users.manage'], 'same');

        $this->actingAs($delegate)
            ->put("/admin/users/{$delegate->id}", ['name' => 'Me', 'email' => $delegate->email, 'roles' => [$same->id]])
            ->assertRedirect();

        $this->assertFalse($delegate->fresh()->hasRole('same'));
        $this->assertSame('Me', $delegate->fresh()->name);
    }

    public function test_the_role_list_offers_only_roles_the_user_manager_may_hand_out(): void
    {
        $delegate = $this->createUserWithPermissions(['admin.access', 'users.manage']);
        $user = $this->createUser();
        $this->roleWith(['users.manage'], 'offered');
        $this->roleWith(['roles.manage'], 'withheld');

        $this->actingAs($delegate)->get("/admin/users/{$user->id}/edit")
            ->assertOk()
            ->assertSee('offered')
            ->assertDontSee('withheld');
    }

    public function test_an_administrator_still_hands_out_the_administrator_role(): void
    {
        $user = $this->createUser(['email' => 'plain@example.com']);
        $administrator = Role::firstOrCreate(['name' => 'administrator']);

        $this->actingAs($this->createAdmin())
            ->put("/admin/users/{$user->id}", ['name' => $user->name, 'email' => $user->email, 'roles' => [$administrator->id]])
            ->assertRedirect();

        $this->assertTrue($user->fresh()->hasRole('administrator'));
    }

    public function test_existing_roles_keep_working_after_the_upgrade(): void
    {
        $this->assertTrue(Schema::hasColumn('roles', 'permissions'));

        $role = Role::create(['name' => 'old-role']);

        $this->assertNull($role->fresh()->permissions);
    }

    public function test_anyone_who_enters_the_admin_area_can_be_required_to_use_a_second_factor(): void
    {
        config(['auth.two_factor.require_for_administrators' => true]);
        $delegate = $this->createUserWithPermissions(['admin.access']);

        $this->actingAs($delegate)->get('/admin')->assertRedirect(route('account'));

        $this->enableTwoFactor($delegate);

        $this->get('/admin')->assertOk();
    }

    public function test_someone_who_manages_roles_grants_only_permissions_they_have(): void
    {
        $manager = $this->createUserWithPermissions(['admin.access', 'roles.manage']);
        $own = $manager->roles->firstWhere('name', '!=', 'authenticated');
        $other = $this->roleWith(['logs.view'], 'other');

        $this->actingAs($manager)
            ->put('/admin/permissions', ['permissions' => [
                $own->id => ['admin.access', 'users.manage', 'roles.manage'],
                $other->id => ['admin.access'],
            ]])
            ->assertRedirect(route('admin.permissions'));

        // Not even to their own role.
        $this->assertSame(['admin.access', 'roles.manage'], $own->fresh()->permissions);
        // What the manager lacks stays as it was, ticked or not; the rest is theirs to change.
        $this->assertSame(['admin.access', 'logs.view'], $other->fresh()->permissions);
        $this->assertFalse($manager->fresh()->hasPermission('users.manage'));
    }

    public function test_the_matrix_locks_the_permissions_a_role_manager_lacks(): void
    {
        $manager = $this->createUserWithPermissions(['admin.access', 'roles.manage']);
        $html = $this->actingAs($manager)->get('/admin/permissions')->assertOk()->getContent();
        $box = fn (string $permission) => preg_match('/<input[^>]*value="'.preg_quote($permission).'"[^>]*>/', $html, $match) ? $match[0] : '';

        $this->assertStringContainsString('disabled', $box('users.manage'));
        $this->assertStringNotContainsString('disabled', $box('roles.manage'));
    }

    public function test_a_user_manager_cannot_restore_someone_with_more_permissions(): void
    {
        $admin = $this->createAdmin();
        $admin->delete();

        $this->actingAs($this->createUserWithPermissions(['admin.access', 'users.manage']))
            ->post("/admin/users/{$admin->id}/restore")
            ->assertForbidden();

        $this->assertTrue($admin->fresh()->trashed());
    }
}
