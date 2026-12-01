<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DoctorTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_healthy_installation_passes(): void
    {
        $this->artisan('app:doctor')->assertSuccessful();
    }

    public function test_a_missing_application_key_is_reported_with_its_fix(): void
    {
        config(['app.key' => '']);

        $this->artisan('app:doctor')
            ->expectsOutputToContain('php artisan key:generate')
            ->assertFailed();
    }

    public function test_a_migration_that_has_not_run_is_reported_with_its_fix(): void
    {
        DB::table('migrations')->where('migration', '2026_12_01_000000_create_sessions_table')->delete();

        $this->artisan('app:doctor')
            ->expectsOutputToContain('php artisan migrate')
            ->assertFailed();
    }

    public function test_debug_mode_in_production_is_reported_with_its_fix(): void
    {
        $this->app['env'] = 'production';
        config(['app.debug' => true]);

        $this->artisan('app:doctor')
            ->expectsOutputToContain('APP_DEBUG=false')
            ->assertFailed();
    }

    public function test_missing_assets_fail_in_production(): void
    {
        $this->app['env'] = 'production';
        config(['app.debug' => false]);
        $this->app->usePublicPath(storage_path('framework/testing/no-assets'));

        $this->artisan('app:doctor')
            ->expectsOutputToContain('npm run build')
            ->assertFailed();
    }

    public function test_the_offline_licensing_driver_fails_in_production_and_is_named_elsewhere(): void
    {
        config(['protection.driver' => 'fake']);

        $this->artisan('app:doctor')->expectsOutputToContain('offline')->assertSuccessful();

        $this->app['env'] = 'production';
        config(['app.debug' => false]);
        $this->app->usePublicPath(storage_path('framework/testing/no-assets'));

        $this->artisan('app:doctor')->expectsOutputToContain('NETLICENSING_DRIVER=netlicensing')->assertFailed();
    }

    public function test_licensing_is_reported_as_optional_and_not_as_a_failure(): void
    {
        config(['protection.product_number' => null, 'protection.connection.api_key' => null]);

        $this->artisan('app:doctor')
            ->expectsOutputToContain('NetLicensing (optional)')
            ->assertSuccessful();
    }

    public function test_secrets_are_not_printed(): void
    {
        config([
            'protection.product_number' => 'PRODUCT-1',
            'protection.connection.api_key' => 'super-secret-key',
        ]);

        Artisan::call('app:doctor');

        $this->assertStringNotContainsString('super-secret-key', Artisan::output());
    }
}
