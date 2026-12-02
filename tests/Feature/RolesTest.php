<?php

namespace Tests\Feature;

use App\Models\Auth\Role\Role;
use App\Models\Auth\User\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class RolesTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    public function test_role_screens_are_only_for_those_who_manage_roles(): void
    {
        $role = Role::create(['name' => 'editor']);

        foreach (['/admin/roles', '/admin/roles/create', "/admin/roles/{$role->id}/edit"] as $page) {
            auth()->logout();
            $this->get($page)->assertRedirect(route('login'));
            $this->actingAs($this->createUser())->get($page)->assertForbidden();
            $this->actingAs($this->createUserWithPermissions(['roles.manage']))->get($page)->assertOk();
        }

        $this->actingAs($this->createUser())->post('/admin/roles', ['name' => 'intruder'])->assertForbidden();
        $this->assertDatabaseMissing('roles', ['name' => 'intruder']);
    }

    public function test_the_list_shows_each_role_with_its_people_and_permissions(): void
    {
        $role = Role::create(['name' => 'editor', 'description' => 'Writes the news']);
        $role->forceFill(['permissions' => ['announcements.view', 'announcements.manage']])->save();
        $this->createUser([], ['editor']);

        $this->actingAs($this->createAdmin())->get(route('admin.roles.index'))
            ->assertOk()
            ->assertSee('Writes the news')
            ->assertSee(trans_choice('views.admin.roles.people', 1))
            ->assertSee(__('permissions.announcements.manage'))
            ->assertSee('href="'.route('admin.roles.edit', $role).'"', false);

        $this->get(route('admin.roles.index', ['q' => 'news']))->assertSee('editor')->assertDontSee('>administrator<', false);
    }

    public function test_a_role_is_created_with_a_description_and_its_permissions(): void
    {
        $this->actingAs($this->createAdmin())
            ->post(route('admin.roles.store'), [
                'name' => 'support',
                'description' => 'Helps users',
                'permissions' => ['admin.access', 'users.manage'],
            ])
            ->assertRedirect();

        $role = Role::where('name', 'support')->firstOrFail();
        $this->assertSame('Helps users', $role->description);
        $this->assertSame(['admin.access', 'users.manage'], $role->permissions);
        $this->assertDatabaseHas('activity_log', ['event' => 'roles.created']);
    }

    public function test_names_are_unique_and_required(): void
    {
        $this->actingAs($this->createAdmin());

        $this->post(route('admin.roles.store'), ['name' => ''])->assertSessionHasErrors('name');
        $this->post(route('admin.roles.store'), ['name' => 'administrator'])->assertSessionHasErrors('name');
    }

    public function test_nobody_grants_a_permission_they_lack_and_unknown_ones_are_refused(): void
    {
        $role = Role::create(['name' => 'helpers']);
        $role->forceFill(['permissions' => ['logs.view']])->save();
        $manager = $this->createUserWithPermissions(['admin.access', 'roles.manage', 'users.manage']);

        $this->actingAs($manager)
            ->put(route('admin.roles.update', $role), ['name' => 'helpers', 'permissions' => ['users.manage', 'activity.view']])
            ->assertRedirect();

        // "activity.view" is not theirs to give; "logs.view" is kept, since they could not take it away either.
        $this->assertSame(['users.manage', 'logs.view'], $role->fresh()->permissions);

        $this->put(route('admin.roles.update', $role), ['name' => 'helpers', 'permissions' => ['made.up']])
            ->assertSessionHasErrors('permissions.0');
    }

    public function test_protected_roles_keep_their_names_and_the_administrator_keeps_everything(): void
    {
        $this->actingAs($this->createAdmin());
        $administrator = Role::where('name', 'administrator')->firstOrFail();
        $default = Role::where('name', 'authenticated')->firstOrFail();

        $this->put(route('admin.roles.update', $default), ['name' => 'renamed'])->assertSessionHasErrors('name');
        $this->delete(route('admin.roles.destroy', $default))->assertRedirect();
        $this->assertModelExists($default);

        $this->put(route('admin.roles.update', $administrator), ['name' => 'administrator', 'description' => 'All of it', 'permissions' => []]);
        $this->assertNull($administrator->fresh()->permissions);
        $this->assertSame('All of it', $administrator->fresh()->description);

        $this->get(route('admin.roles.edit', $administrator))->assertSee(__('views.admin.roles.administrator_note'));
    }

    public function test_a_role_is_duplicated_with_its_permissions_and_a_free_name(): void
    {
        $role = Role::create(['name' => 'editor', 'description' => 'Writes']);
        $role->forceFill(['permissions' => ['announcements.manage']])->save();
        $this->actingAs($this->createAdmin());

        $this->post(route('admin.roles.duplicate', $role))->assertRedirect();
        $this->post(route('admin.roles.duplicate', $role))->assertRedirect();

        $copy = Role::where('name', __('views.admin.roles.copy_name', ['name' => 'editor']))->firstOrFail();
        $this->assertSame(['announcements.manage'], $copy->permissions);
        $this->assertSame(0, $copy->users()->count());
        $this->assertTrue(Role::where('name', __('views.admin.roles.copy_name', ['name' => 'editor']).' 2')->exists());
    }

    public function test_deleting_a_role_takes_it_from_its_people(): void
    {
        $role = Role::create(['name' => 'temporary']);
        $user = $this->createUser([], ['authenticated', 'temporary']);

        $this->actingAs($this->createAdmin())->delete(route('admin.roles.destroy', $role))->assertRedirect(route('admin.roles.index'));

        $this->assertModelMissing($role);
        $this->assertSame(['authenticated'], $user->fresh()->roles->pluck('name')->all());
    }

    public function test_people_are_added_to_a_role_by_email_several_at_once(): void
    {
        $role = Role::create(['name' => 'editor']);
        $first = $this->createUser(['email' => 'first@example.com']);
        $second = $this->createUser(['email' => 'second@example.com']);

        $this->actingAs($this->createAdmin())
            ->post(route('admin.roles.members.store', $role), ['emails' => "First@example.com, second@example.com\nnobody@example.com"])
            ->assertRedirect(route('admin.roles.edit', $role).'#members')
            ->assertSessionHas('flash_success', trans_choice('views.admin.roles.members.added', 2))
            ->assertSessionHas('flash_warning', __('views.admin.roles.members.unknown', ['emails' => 'nobody@example.com']));

        // Roles add up: the users keep the ones they had.
        $this->assertSame(['authenticated', 'editor'], $first->fresh()->roles->pluck('name')->sort()->values()->all());
        $this->assertTrue($second->fresh()->hasRole('editor'));
        $this->assertDatabaseHas('activity_log', ['event' => 'users.updated', 'subject_id' => $first->id]);
    }

    public function test_people_are_removed_from_a_role(): void
    {
        $role = Role::create(['name' => 'editor']);
        $user = $this->createUser([], ['authenticated', 'editor']);

        $this->actingAs($this->createAdmin())
            ->delete(route('admin.roles.members.destroy', [$role, $user]))
            ->assertRedirect(route('admin.roles.edit', $role).'#members');

        $this->assertFalse($user->fresh()->hasRole('editor'));
    }

    public function test_role_membership_follows_the_hand_out_rules(): void
    {
        $manager = $this->createUserWithPermissions(['admin.access', 'roles.manage', 'users.manage']);
        $admin = $this->createAdmin(['email' => 'boss@example.com']);
        $editor = Role::create(['name' => 'editor']);
        $logs = Role::create(['name' => 'log-readers']);
        $logs->forceFill(['permissions' => ['logs.view']])->save();
        $administrator = Role::where('name', 'administrator')->firstOrFail();
        $plain = $this->createUser(['email' => 'plain@example.com']);

        $this->actingAs($manager);

        // Not the administrator role, nor a role with permissions the manager lacks.
        $this->post(route('admin.roles.members.store', $administrator), ['emails' => 'plain@example.com'])->assertForbidden();
        $this->post(route('admin.roles.members.store', $logs), ['emails' => 'plain@example.com'])->assertForbidden();
        // Administrators are only touched by administrators; the others go ahead.
        $this->post(route('admin.roles.members.store', $editor), ['emails' => 'boss@example.com, plain@example.com'])
            ->assertSessionHas('flash_warning', __('views.admin.roles.members.refused', ['emails' => 'boss@example.com']));
        $this->assertFalse($admin->fresh()->hasRole('editor'));
        $this->assertTrue($plain->fresh()->hasRole('editor'));

        // Nor their own roles.
        $this->post(route('admin.roles.members.store', $editor), ['emails' => $manager->email])
            ->assertSessionHas('flash_warning');
        $this->assertFalse($manager->fresh()->hasRole('editor'));
        $this->delete(route('admin.roles.members.destroy', [$editor, $plain]))->assertRedirect();
        $this->assertFalse($plain->fresh()->hasRole('editor'));
    }

    public function test_the_edit_page_lists_the_people_and_marks_permissions_that_need_a_plan(): void
    {
        $role = Role::create(['name' => 'editor']);
        $this->createUser(['email' => 'member@example.com'], ['editor']);

        $this->actingAs($this->createAdmin())->get(route('admin.roles.edit', $role))
            ->assertOk()
            ->assertSee('member@example.com')
            ->assertSee(__('views.admin.roles.needs_plan'))
            ->assertSee('name="permissions[]" value="members.view"', false);
    }

    public function test_users_get_several_roles_from_their_page(): void
    {
        Role::create(['name' => 'editor']);
        Role::create(['name' => 'support']);
        $user = $this->createUser();
        $ids = Role::whereIn('name', ['authenticated', 'editor', 'support'])->pluck('id')->all();

        $this->actingAs($this->createAdmin())->put(route('admin.users.update', $user), [
            'name' => $user->name, 'email' => $user->email, 'active' => 1, 'confirmed' => 1, 'roles' => $ids,
        ]);

        $this->assertEqualsCanonicalizing(['authenticated', 'editor', 'support'], $user->fresh()->roles->pluck('name')->all());
        $this->assertInstanceOf(User::class, $user);
    }
}
