<?php

namespace Tests\Feature;

use App\Helpers\Protection\Diagnostics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Mockery;
use NetLicensing\NetLicensingCurl;
use NetLicensing\NetLicensingService;
use ReflectionProperty;
use Tests\TestCase;

/**
 * "app:doctor" says in plain words what is wrong with the NetLicensing settings.
 */
class LicensingDiagnosticsTest extends TestCase
{
    use RefreshDatabase;

    private $curl;

    private $originalCurl;

    protected function setUp(): void
    {
        parent::setUp();

        $property = new ReflectionProperty(NetLicensingService::class, 'curl');
        $this->originalCurl = $property->getValue(NetLicensingService::getInstance());
        $this->curl = Mockery::mock(NetLicensingCurl::class)->makePartial();
        $this->curl->shouldReceive('setHeader', 'removeHeader');
        $property->setValue(NetLicensingService::getInstance(), $this->curl);

        config([
            'protection.product_number' => 'PRODUCT-1',
            'protection.membership.product_module_number' => 'MODULE-1',
            'protection.connection.security_mode' => 'APIKEY',
            'protection.connection.api_key' => 'a-key',
        ]);
    }

    protected function tearDown(): void
    {
        (new ReflectionProperty(NetLicensingService::class, 'curl'))->setValue(NetLicensingService::getInstance(), $this->originalCurl);
        parent::tearDown();
    }

    /** NetLicensing answers every request with this status. */
    private function answer(int $status): void
    {
        $this->curl->shouldReceive('get', 'post')->andReturnUsing(function () use ($status) {
            $this->curl->httpStatusCode = $status;

            return (object) [];
        });
        $this->curl->shouldReceive('toArray')->andReturn(['httpStatusCode' => $status]);
    }

    /** The output of "app:doctor"; it must succeed, because licensing is optional. */
    private function doctor(array $options = []): string
    {
        $this->assertSame(0, Artisan::call('app:doctor', $options));

        return Artisan::output();
    }

    public function test_a_complete_configuration_passes_without_asking_the_service(): void
    {
        $this->curl->shouldNotReceive('get');
        $this->curl->shouldNotReceive('post');

        $this->artisan('app:doctor')->assertSuccessful();
    }

    public function test_a_mistyped_security_mode_is_named(): void
    {
        config(['protection.connection.security_mode' => 'APIKYE']);

        $output = $this->doctor();
        $this->assertStringContainsString('NETLICENSING_SECURITY_MODE', $output);
        $this->assertStringContainsString('APIKYE', $output);
    }

    public function test_a_missing_key_is_named_for_the_chosen_mode(): void
    {
        config(['protection.connection.api_key' => null]);

        $output = $this->doctor();
        $this->assertStringContainsString('NETLICENSING_APIKEY', $output);

        config(['protection.connection.security_mode' => 'BASIC_AUTH', 'protection.connection.username' => null]);

        $output = $this->doctor();
        $this->assertStringContainsString('NETLICENSING_USERNAME', $output);
    }

    public function test_a_missing_product_or_module_number_is_named(): void
    {
        config(['protection.product_number' => null, 'protection.membership.product_module_number' => null]);

        $output = $this->doctor();
        $this->assertStringContainsString('NETLICENSING_PRODUCT_NUMBER', $output);
        $this->assertStringContainsString('NETLICENSING_PRODUCT_MODULE_NUMBER', $output);
    }

    public function test_rejected_credentials_are_named_when_the_service_is_asked(): void
    {
        $this->answer(401);

        $output = $this->doctor(['--licensing' => true]);
        $this->assertStringContainsString('rejected', $output);
        $this->assertStringContainsString('NETLICENSING_APIKEY', $output);
    }

    public function test_an_unknown_product_is_named_when_the_service_is_asked(): void
    {
        $this->answer(404);

        $output = $this->doctor(['--licensing' => true]);
        $this->assertStringContainsString('PRODUCT-1', $output);
        $this->assertStringContainsString('NETLICENSING_PRODUCT_NUMBER', $output);
    }

    public function test_a_key_that_may_not_read_is_not_called_wrong(): void
    {
        $this->answer(403);

        $output = $this->doctor(['--licensing' => true]);
        $this->assertStringContainsString('role', $output);
        $this->assertStringNotContainsString('rejected', $output);
    }

    public function test_an_unreachable_service_is_named(): void
    {
        $this->curl->shouldReceive('get', 'post')->andThrow(new \ErrorException('Could not resolve host'));

        $output = $this->doctor(['--licensing' => true]);
        $this->assertStringContainsString('could not be reached', $output);
    }

    public function test_the_service_is_never_asked_by_the_offline_driver(): void
    {
        config(['protection.driver' => 'fake']);
        $this->curl->shouldNotReceive('get');
        $this->curl->shouldNotReceive('post');

        $this->artisan('app:doctor', ['--licensing' => true])->assertSuccessful();
    }

    public function test_missing_settings_name_their_step_of_the_guide(): void
    {
        config(['protection.connection.api_key' => null, 'protection.product_number' => null, 'protection.membership.product_module_number' => null]);

        $output = implode("\n", array_column(app(Diagnostics::class)->settings(), 'hint'));
        $guide = config('protection.guide_url');

        $this->assertStringContainsString($guide.'#7-api-key', $output);
        $this->assertStringContainsString($guide.'#4-product', $output);
        $this->assertStringContainsString($guide.'#5-subscription-module', $output);
    }

    public function test_the_pricing_module_is_checked_only_when_an_entitlement_names_it(): void
    {
        config(['protection.pricing.product_module_number' => null]);
        $this->assertStringNotContainsString('NETLICENSING_PRICING_MODULE_NUMBER', $this->doctor());

        config(['permissions.entitlements' => ['reports.view' => ['protection.pricing.product_module_number', 'REPORTS']]]);
        $output = $this->doctor();
        $this->assertStringContainsString('NETLICENSING_PRICING_MODULE_NUMBER', $output);
        $output = implode("\n", array_column(app(Diagnostics::class)->settings(), 'hint'));

        $this->assertStringContainsString('NETLICENSING_PRICING_MODULE_NUMBER', $output);
        $this->assertStringContainsString(config('protection.guide_url').'#6-pricing-table-module', $output);
    }

    public function test_an_unknown_pricing_module_is_named_when_the_service_is_asked(): void
    {
        config(['protection.pricing.product_module_number' => 'PRICING-1']);
        $this->answer(404);

        $output = $this->doctor(['--licensing' => true]);
        $this->assertStringContainsString('PRICING-1', $output);
        $this->assertStringContainsString('NETLICENSING_PRICING_MODULE_NUMBER', $output);
    }
}
