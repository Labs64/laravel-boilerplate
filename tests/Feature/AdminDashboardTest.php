<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    private string $logFile;

    protected function setUp(): void
    {
        parent::setUp();
        $this->logFile = storage_path('logs/laravel-2001-01-02.log');
    }

    protected function tearDown(): void
    {
        File::delete($this->logFile);
        parent::tearDown();
    }

    public static function adminPages(): array
    {
        return [['/admin'], ['/admin/users'], ['/admin/membership']];
    }

    #[DataProvider('adminPages')]
    public function test_admin_pages_are_only_for_administrators(string $page): void
    {
        $this->get($page)->assertRedirect(route('login'));
        $this->actingAs($this->createUser())->get($page)->assertForbidden();
        $this->actingAs($this->createAdmin())->get($page)->assertOk();
    }

    public function test_dashboard_shows_what_needs_attention(): void
    {
        $admin = $this->createAdmin();
        $this->createUser(['confirmed' => false]);
        $this->createUser(['active' => false])->forceFill(['two_factor_confirmed_at' => now()])->save();
        $this->createUser()->forceFill(['created_at' => now()->subMonth()])->save();
        $member = $this->createUser();
        $this->cacheValidation($member, true);

        $this->actingAs($admin)->get('/admin')->assertOk()->assertViewHas('counts', [
            'users' => 5,
            'users_new' => 4,
            'users_unconfirmed' => 1,
            'users_inactive' => 1,
            'two_factor' => 1,
            'memberships' => 1,
        ]);
    }

    public function test_the_widgets_follow_the_permissions_of_the_viewer(): void
    {
        $newcomer = $this->createUser(['name' => 'Nora Newcomer']);

        $this->actingAs($this->createUserWithPermissions(['admin.access']))->get('/admin')
            ->assertOk()
            ->assertDontSee('Nora Newcomer')
            ->assertDontSee('id="recent_activity"', false)
            ->assertDontSee('id="log_activity"', false);
        $this->get(route('admin.dashboard.log.chart', ['start' => '2001-01-01', 'end' => '2001-01-02']))->assertForbidden();

        $this->actingAs($this->createUserWithPermissions(['admin.access', 'users.manage', 'activity.view', 'logs.view']))->get('/admin')
            ->assertSee('Nora Newcomer')
            ->assertSee(route('admin.users.show', $newcomer), false)
            ->assertSee('id="recent_activity"', false)
            ->assertSee('id="log_activity"', false);
    }

    public function test_a_failing_check_is_shown_on_the_dashboard_with_its_fix(): void
    {
        $this->app['env'] = 'production';
        config(['mail.default' => 'log']);

        $this->actingAs($this->createAdmin())->get('/admin')
            ->assertOk()
            ->assertSee(__('views.admin.dashboard.doctor.title'))
            ->assertSee('Set MAIL_MAILER');
    }

    public function test_log_chart_counts_entries_per_level_and_day(): void
    {
        File::put($this->logFile, implode("\n", [
            '[2001-01-02 10:00:00] testing.ERROR: first {"exception":"x"}',
            '[stacktrace]',
            '#0 [internal function]: something()',
            '[2001-01-02 11:00:00] testing.ERROR: second',
            '[2001-01-02 12:00:00] testing.WARNING: third',
            '',
        ]));

        $this->actingAs($this->createAdmin())
            ->getJson('/admin/dashboard/log-chart?start=2001-01-01&end=2001-01-03')
            ->assertOk()
            ->assertJsonPath('error.2001-01-02', 2)
            ->assertJsonPath('warning.2001-01-02', 1)
            ->assertJsonPath('error.2001-01-01', 0)
            ->assertJsonPath('debug.2001-01-03', 0);
    }

    public function test_log_chart_validates_the_date_range(): void
    {
        $this->actingAs($this->createAdmin())
            ->getJson('/admin/dashboard/log-chart?start=2001-01-05&end=2001-01-01')
            ->assertStatus(422);
    }

    public function test_registration_chart_counts_every_provider_and_the_accounts_with_none(): void
    {
        $admin = $this->createAdmin();
        $this->createUser()->providers()->create(['provider' => 'facebook', 'provider_id' => '1']);
        $linked = $this->createUser();
        $linked->providers()->create(['provider' => 'github', 'provider_id' => '2']);
        $linked->providers()->create(['provider' => 'google', 'provider_id' => '3']);

        $this->actingAs($admin)->getJson('/admin/dashboard/registration-chart')->assertOk()->assertExactJson([
            'registration_form' => 1,
            'bitbucket' => 0,
            'facebook' => 1,
            'github' => 1,
            'google' => 1,
            'linkedin' => 0,
            'twitter' => 0,
        ]);
    }

    public function test_log_viewer_is_only_for_administrators(): void
    {
        $this->get('/admin/log-viewer')->assertRedirect(route('login'));
        $this->actingAs($this->createUser())->get('/admin/log-viewer')->assertForbidden();
        $this->actingAs($this->createAdmin())->get('/admin/log-viewer')->assertOk();
    }

    public function test_the_dashboard_lists_what_needs_attention_with_links_to_act(): void
    {
        $this->createUser(['email' => 'pending@example.com', 'confirmed' => false]);
        $this->createAdmin(['email' => 'second-admin@example.com']);

        $this->actingAs($this->createAdmin())->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('id="attention"', false)
            ->assertSee(trans_choice('views.admin.dashboard.todo.unconfirmed', 1, ['count' => 1]))
            // Neither administrator has turned on two-factor authentication.
            ->assertSee(trans_choice('views.admin.dashboard.todo.admins_without_two_factor', 2, ['count' => 2]))
            ->assertSee(route('admin.users.create'), false);
    }

    public function test_the_dashboard_says_when_nothing_needs_attention(): void
    {
        $admin = $this->createAdmin();
        $admin->forceFill(['two_factor_secret' => encrypt('x'), 'two_factor_confirmed_at' => now()])->save();

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertSee(__('views.admin.dashboard.todo.all_clear'));
    }

    public function test_the_users_counter_shows_fourteen_days_of_sign_ups(): void
    {
        $this->createUser(['email' => 'today@example.com']);

        $page = $this->actingAs($this->createAdmin())->get(route('admin.dashboard'))->getContent();

        $this->assertSame(14, substr_count($page, 'class="spark-bar'));
    }
}
