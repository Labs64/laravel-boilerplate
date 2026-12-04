<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Auth\Role\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useFakeLicensing();
        config(['protection.fake.shop_url' => 'https://shop.example.com/token']);
    }

    public function test_users_land_on_their_home_page_and_administrators_on_the_dashboard(): void
    {
        $user = $this->createUser(['email' => 'jane@example.com']);
        $this->post('/login', ['email' => 'jane@example.com', 'password' => 'secret-password'])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);

        auth()->logout();
        $this->createAdmin(['email' => 'ada@example.com']);
        $this->post('/login', ['email' => 'ada@example.com', 'password' => 'secret-password'])->assertRedirect(route('admin.dashboard'));
    }

    public function test_the_home_page_shows_the_areas_the_plan_and_the_account(): void
    {
        Announcement::factory()->create(['title' => 'Maintenance on Friday']);

        $this->actingAs($this->createUser(['name' => 'Jane Example']))->get(route('home'))
            ->assertOk()
            ->assertSee(__('views.home.greeting', ['name' => 'Jane Example']))
            ->assertSee(route('announcements'), false)
            ->assertSee(route('member.example'), false)
            ->assertSee('Maintenance on Friday')
            ->assertSee(__('views.membership.state.active'))
            ->assertSee(__('views.home.security_two_factor'))
            ->assertSee(route('account').'#group-security', false)
            ->assertSee('<a href="'.route('announcements').'#announcement-', false)->assertSee('">Maintenance on Friday</a>', false);
    }

    public function test_an_area_disappears_when_its_permission_is_unticked_for_the_role(): void
    {
        $user = $this->createUser();
        Announcement::factory()->create(['title' => 'Maintenance on Friday']);
        Role::where('name', 'authenticated')->first()->forceFill(['permissions' => []])->save();

        $this->actingAs($user->fresh())->get(route('home'))
            ->assertOk()
            ->assertDontSee(route('announcements'), false)
            ->assertDontSee('Maintenance on Friday');
        $this->get(route('announcements'))->assertForbidden();
    }

    public function test_the_announcements_area_lists_the_newest_first(): void
    {
        Announcement::factory()->create(['title' => 'Older news', 'created_at' => now()->subDay()]);
        Announcement::factory()->create(['title' => 'Newer news']);

        $this->actingAs($this->createUser())->get(route('announcements'))
            ->assertOk()
            ->assertSeeInOrder(['Newer news', 'Older news']);
    }

    public function test_guests_cannot_open_the_home_page_or_the_areas(): void
    {
        $this->get(route('home'))->assertRedirect(route('login'));
        $this->get(route('announcements'))->assertRedirect(route('login'));
    }

    public function test_the_account_page_shows_the_plan_and_the_way_to_extend_it(): void
    {
        $this->actingAs($this->createUser())->get(route('account'))
            ->assertOk()
            ->assertSee(__('views.membership.state.active'))
            ->assertSee(__('views.membership.shop.extend'))
            ->assertSee('https://shop.example.com/token');
    }

    public function test_the_migration_opens_the_announcements_to_the_default_role_of_an_existing_installation(): void
    {
        Role::where('name', 'authenticated')->delete();
        $role = Role::forceCreate(['name' => 'authenticated', 'permissions' => ['custom.thing']]);
        $migration = require database_path('migrations/2026_12_02_080752_grant_announcements_to_the_default_role.php');

        $migration->up();
        $this->assertSame(['custom.thing', 'announcements.view'], json_decode((string) DB::table('roles')->where('id', $role->id)->value('permissions'), true));

        $migration->down();
        $this->assertSame(['custom.thing'], json_decode((string) DB::table('roles')->where('id', $role->id)->value('permissions'), true));
    }

    public function test_a_new_account_sees_its_setup_progress_with_the_next_steps(): void
    {
        $this->actingAs($this->createUser())->get(route('home'))
            ->assertOk()
            ->assertSee('id="home-setup"', false)
            ->assertSee(__('views.home.setup.progress', ['done' => 1, 'total' => 3]))
            ->assertSee(__('views.home.setup.two_factor_action'));
    }

    public function test_a_manager_sees_the_work_waiting_and_quick_actions(): void
    {
        $this->createUser(['email' => 'pending@example.com', 'confirmed' => false]);
        $manager = $this->createUserWithPermissions(['admin.access', 'users.manage', 'announcements.view', 'announcements.manage']);

        $this->actingAs($manager)->get(route('home'))
            ->assertSee('id="home-admin"', false)
            ->assertSee(route('admin.users.create'), false)
            ->assertSee(route('admin.announcements.create'), false)
            ->assertSee(trans_choice('views.admin.dashboard.todo.unconfirmed', 1, ['count' => 1]));
    }
}
