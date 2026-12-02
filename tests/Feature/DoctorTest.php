<?php

namespace Tests\Feature;

use App\Models\Auth\Role\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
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

    /** A public folder with a front end build, so that production checks pass where none was built (CI). */
    private function withBuiltAssets(): void
    {
        $public = storage_path('framework/testing/built');
        File::ensureDirectoryExists("{$public}/build");
        File::put("{$public}/build/manifest.json", '{}');
        $this->app->usePublicPath($public);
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

    public function test_a_shop_return_name_that_does_not_reach_this_machine_is_a_warning(): void
    {
        // An address resolves without asking DNS, as a name blocked by the router would not.
        config(['app.url' => 'http://localhost', 'protection.defaults.shop.local_return_host' => '192.0.2.1']);

        $this->artisan('app:doctor')
            ->expectsOutputToContain('127.0.0.1 192.0.2.1')
            ->assertSuccessful();
    }

    public function test_the_shop_return_name_is_not_checked_on_a_public_address(): void
    {
        config(['app.url' => 'https://app.example.com', 'protection.defaults.shop.local_return_host' => '192.0.2.1']);

        $this->artisan('app:doctor')
            ->doesntExpectOutputToContain('192.0.2.1')
            ->assertSuccessful();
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

    public function test_addresses_that_differ_only_in_case_are_a_warning(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('The unique index of MariaDB and MySQL ignores case: such addresses cannot exist.');
        }

        foreach (['Twin@Example.com', 'twin@example.com'] as $email) {
            DB::table('users')->insert(['name' => 'Twin', 'email' => $email, 'password' => 'x', 'confirmation_code' => (string) Str::uuid()]);
        }

        $this->artisan('app:doctor')
            ->expectsOutputToContain('twin@example.com')
            ->assertSuccessful();
    }

    public function test_passkeys_on_a_plain_http_address_are_a_warning(): void
    {
        config(['app.url' => 'http://app.example.com']);

        $this->artisan('app:doctor')
            ->expectsOutputToContain('Passkeys work only on HTTPS')
            ->assertSuccessful();
    }

    public function test_passkeys_on_https_or_localhost_are_fine(): void
    {
        foreach (['https://app.example.com', 'http://localhost:8080'] as $url) {
            config(['app.url' => $url]);

            $this->artisan('app:doctor')->doesntExpectOutputToContain('Passkeys work only on HTTPS')->assertSuccessful();
        }
    }

    public function test_open_registration_in_production_is_a_warning(): void
    {
        $this->app['env'] = 'production';
        $this->withBuiltAssets();
        config(['app.debug' => false, 'auth.users.registration' => true]);

        $this->artisan('app:doctor')->expectsOutputToContain('ENABLE_REGISTRATION=false')->assertSuccessful();
    }

    public function test_closed_registration_in_production_is_fine(): void
    {
        $this->app['env'] = 'production';
        $this->withBuiltAssets();
        config(['app.debug' => false, 'auth.users.registration' => false]);

        $this->artisan('app:doctor')->doesntExpectOutputToContain('ENABLE_REGISTRATION=false')->assertSuccessful();
    }

    public function test_an_area_the_default_role_lacks_is_reported_but_not_granted(): void
    {
        config(['permissions.areas' => ['announcements.view', 'members.view']]);
        Role::firstOrNew(['name' => 'authenticated'])->forceFill(['permissions' => ['announcements.view']])->save();

        $this->artisan('app:doctor')
            ->expectsOutputToContain('members.view')
            ->assertSuccessful();

        $this->assertSame(['announcements.view'], Role::where('name', 'authenticated')->first()->permissions);
    }
}
