<?php

namespace Tests\Feature;

use App\Models\Auth\Role\Role;
use App\Models\Auth\User\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Activitylog\Models\Activity;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->createAdmin(['name' => 'Ada Admin']);
        $this->actingAs($this->admin);
    }

    private function last(): Activity
    {
        return Activity::latest('id')->firstOrFail();
    }

    public function test_inviting_a_user_is_logged_with_who_did_it(): void
    {
        Notification::fake();

        $this->post('/admin/users', ['name' => 'New Person', 'email' => 'new@example.com']);

        $activity = $this->last();
        $this->assertSame('users.invited', $activity->description);
        $this->assertTrue($activity->causer->is($this->admin));
        $this->assertSame('new@example.com', $activity->subject->email);
    }

    public function test_changing_a_user_logs_what_changed_but_never_the_password(): void
    {
        $user = $this->createUser(['name' => 'Old Name', 'email' => 'old@example.com']);
        $role = Role::create(['name' => 'editor']);

        $this->put("/admin/users/{$user->id}", [
            'name' => 'New Name',
            'email' => 'old@example.com',
            'password' => 'a-brand-new-password',
            'password_confirmation' => 'a-brand-new-password',
            'active' => '1',
            'confirmed' => '1',
            'roles' => [Role::firstOrCreate(['name' => 'authenticated'])->id, $role->id],
        ]);

        $activity = $this->last();
        $properties = $activity->properties;
        $this->assertSame('users.updated', $activity->description);
        $this->assertEquals(['old' => 'Old Name', 'new' => 'New Name'], $properties['changes']['name']);
        $this->assertTrue($properties['password_changed']);
        $this->assertSame(['editor'], $properties['roles_added']);
        $this->assertStringNotContainsString('a-brand-new-password', $activity->toJson());
        $this->assertStringNotContainsString($user->fresh()->password, $activity->toJson());
    }

    public function test_an_update_that_changes_nothing_is_not_logged(): void
    {
        $user = $this->createUser(['email' => 'same@example.com']);

        $this->put("/admin/users/{$user->id}", ['name' => $user->name, 'email' => 'same@example.com', 'active' => '1', 'confirmed' => '1']);

        $this->assertSame(0, Activity::where('description', 'users.updated')->count());
    }

    public function test_deleting_and_restoring_a_user_are_logged(): void
    {
        $user = $this->createUser();

        $this->delete("/admin/users/{$user->id}/destroy");
        $this->assertSame('users.deleted', $this->last()->description);

        $this->post("/admin/users/{$user->id}/restore");
        $this->assertSame('users.restored', $this->last()->description);
        $this->assertSame($user->id, $this->last()->subject_id);
    }

    public function test_roles_are_logged_when_created_renamed_changed_and_deleted(): void
    {
        $role = Role::create(['name' => 'editor']);
        $this->assertSame('roles.created', $this->last()->description);

        $role->update(['name' => 'writer']);
        $this->assertEquals(['old' => 'editor', 'new' => 'writer'], $this->last()->properties['changes']['name']);

        $this->put(route('admin.roles.update', $role), ['name' => 'writer', 'permissions' => ['users.manage']]);
        $this->assertSame('roles.updated', $this->last()->description);
        $this->assertEquals(['old' => null, 'new' => ['users.manage']], $this->last()->properties['changes']['permissions']);

        $role->delete();
        $this->assertSame('roles.deleted', $this->last()->description);
    }

    public function test_a_check_of_a_licence_by_an_administrator_is_logged(): void
    {
        $this->useFakeLicensing('valid');
        $user = $this->createUser();

        $this->post("/admin/membership/{$user->id}/repeat");

        $this->assertSame('licensing.checked', $this->last()->description);
        $this->assertSame('licensing', $this->last()->log_name);
    }

    public function test_the_screen_lists_what_happened_and_who_did_it(): void
    {
        Role::create(['name' => 'editor']);

        $this->get('/admin/activity')
            ->assertOk()
            ->assertSee('Ada Admin')
            ->assertSee(__('views.admin.activity.events.roles.created'))
            ->assertSee('editor');
    }

    public function test_the_screen_can_be_filtered_by_area_and_searched(): void
    {
        Role::create(['name' => 'editor']);
        $this->useFakeLicensing('valid');
        $this->post("/admin/membership/{$this->createUser()->id}/repeat");

        $this->get('/admin/activity?log=licensing')
            ->assertSee(__('views.admin.activity.events.licensing.checked'))
            ->assertDontSee(__('views.admin.activity.events.roles.created'));

        $this->get('/admin/activity?q=editor')
            ->assertSee(__('views.admin.activity.events.roles.created'))
            ->assertDontSee(__('views.admin.activity.events.licensing.checked'));
    }

    public function test_the_screen_needs_its_permission(): void
    {
        $this->actingAs($this->createUserWithPermissions(['admin.access']))->get('/admin/activity')->assertForbidden();

        $this->actingAs($this->createUserWithPermissions(['admin.access', 'activity.view']))->get('/admin/activity')->assertOk();
    }

    public function test_old_entries_are_removed_after_the_retention_and_the_clean_up_is_scheduled(): void
    {
        $this->assertSame(365, config('activitylog.clean_after_days'));

        activity()->log('old.entry');
        Activity::query()->update(['created_at' => now()->subDays(400)]);
        activity()->log('recent.entry');

        $this->artisan('activitylog:clean', ['--force' => true])->assertSuccessful();

        $this->assertSame(['recent.entry'], Activity::pluck('description')->all());

        $commands = collect(app(Schedule::class)->events())->map(fn ($event) => $event->command)->implode(' ');
        $this->assertStringContainsString('activitylog:clean', $commands);
    }
}
