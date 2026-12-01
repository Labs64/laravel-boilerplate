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
        return [['/admin'], ['/admin/users'], ['/admin/users/restore'], ['/admin/membership']];
    }

    #[DataProvider('adminPages')]
    public function test_admin_pages_are_only_for_administrators(string $page): void
    {
        $this->get($page)->assertRedirect(route('login'));
        $this->actingAs($this->createUser())->get($page)->assertForbidden();
        $this->actingAs($this->createAdmin())->get($page)->assertOk();
    }

    public function test_dashboard_shows_user_counts(): void
    {
        $admin = $this->createAdmin();
        $this->createUser(['confirmed' => false]);
        $this->createUser(['active' => false]);

        $this->actingAs($admin)->get('/admin')->assertOk()->assertViewHas('counts', [
            'users' => 3,
            'users_unconfirmed' => 1,
            'users_inactive' => 1,
            // The membership page and the licensed example.
            'protected_pages' => 2,
        ]);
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

    public function test_registration_chart_counts_sources(): void
    {
        $admin = $this->createAdmin();
        $this->createUser()->providers()->create(['provider' => 'facebook', 'provider_id' => '1']);

        $this->actingAs($admin)->getJson('/admin/dashboard/registration-chart')->assertOk()->assertExactJson([
            'registration_form' => 1,
            'google' => 0,
            'facebook' => 1,
            'twitter' => 0,
        ]);
    }

    public function test_log_viewer_is_only_for_administrators(): void
    {
        $this->get('/admin/log-viewer')->assertRedirect(route('login'));
        $this->actingAs($this->createUser())->get('/admin/log-viewer')->assertForbidden();
        $this->actingAs($this->createAdmin())->get('/admin/log-viewer')->assertOk();
    }
}
