<?php

namespace Tests\Feature;

use App\Support\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    public function test_the_sidebar_is_built_from_the_menu_configuration(): void
    {
        config(['menu' => [['label' => 'Catalogue', 'items' => [
            ['label' => 'Everyone sees this', 'route' => 'admin.users', 'icon' => 'users'],
            ['label' => 'Outside link', 'url' => 'https://example.com/docs', 'icon' => 'external'],
        ]]]]);

        $this->actingAs($this->createAdmin())->get('/admin')
            ->assertSee('Everyone sees this')
            ->assertSee('https://example.com/docs')
            ->assertDontSee('Restore Users');
    }

    public function test_items_the_user_may_not_use_and_unknown_routes_are_left_out(): void
    {
        Gate::define('never', fn () => false);
        config(['menu' => [
            ['label' => 'Visible', 'items' => [
                ['label' => 'Users', 'route' => 'admin.users'],
                ['label' => 'Secret', 'route' => 'admin.users', 'can' => 'never'],
                ['label' => 'Missing', 'route' => 'admin.not-built-yet'],
            ]],
            ['label' => 'Empty group', 'items' => [['label' => 'Hidden', 'route' => 'admin.users', 'can' => 'never']]],
        ]]);
        $this->actingAs($this->createAdmin());

        $groups = app(Menu::class)->groups();

        $this->assertSame(['Visible'], array_column($groups, 'label'));
        $this->assertSame(['Users'], array_column($groups[0]['items'], 'label'));
    }

    public function test_a_group_may_need_a_permission_for_all_its_items(): void
    {
        config(['menu' => [
            ['label' => 'Workspace', 'items' => [['label' => 'Home', 'route' => 'home']]],
            ['label' => 'Administration', 'can' => 'admin.access', 'items' => [['label' => 'Users', 'route' => 'admin.users']]],
        ]]);

        $this->actingAs($this->createUser());
        $this->assertSame(['Workspace'], array_column(app(Menu::class)->groups(), 'label'));

        $this->actingAs($this->createUserWithPermissions(['admin.access']));
        $this->assertSame(['Workspace', 'Administration'], array_column(app(Menu::class)->groups(), 'label'));
    }

    public function test_every_signed_in_user_gets_the_sidebar_with_only_their_areas(): void
    {
        $this->actingAs($this->createUser())->get(route('home'))
            ->assertOk()
            ->assertSee('id="sidebar"', false)
            ->assertSee(route('announcements'), false)
            ->assertDontSee(route('admin.dashboard'), false)
            ->assertDontSee(route('admin.users'), false);
    }

    public function test_the_areas_are_the_workspace_items_after_home(): void
    {
        $this->actingAs($this->createUser());

        $areas = app(Menu::class)->areas();

        $this->assertSame([route('announcements'), route('member.example')], array_column($areas, 'href'));
        $this->assertNotEmpty($areas[0]['description']);
    }

    public function test_the_current_page_is_marked_active(): void
    {
        $user = $this->createUser();

        $this->actingAs($this->createAdmin())->get("/admin/users/{$user->id}/edit")
            ->assertSee('class="nav-link active" href="'.route('admin.users').'"', false);
    }

    public function test_the_command_palette_receives_the_pages_of_this_application(): void
    {
        $response = $this->actingAs($this->createAdmin())->get('/admin');

        preg_match('#<script type="application/json" id="admin-shell">(.*?)</script>#s', $response->getContent(), $match);
        $shell = json_decode($match[1] ?? '', true);

        $this->assertContains(route('admin.roles.index'), array_column($shell['pages'], 'href'));
        $this->assertContains(route('admin.users'), array_column($shell['pages'], 'href'));
        $this->assertNotEmpty($shell['labels']['confirm']);
    }

    public function test_every_admin_page_has_its_own_title(): void
    {
        $this->actingAs($this->createAdmin())->get('/admin/users')
            ->assertSee('<title>Users | '.config('app.name').'</title>', false);
    }
}
