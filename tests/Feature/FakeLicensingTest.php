<?php

namespace Tests\Feature;

use App\Helpers\Protection\FakeLicensing;
use App\Helpers\Protection\NetLicensing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use NetLicensing\NetLicensingCurl;
use NetLicensing\NetLicensingService;
use NetLicensing\RestException;
use ReflectionProperty;
use RuntimeException;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

/**
 * The offline driver answers like NetLicensing, from the configuration.
 */
class FakeLicensingTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    private $originalCurl;

    protected function setUp(): void
    {
        parent::setUp();

        // Nothing may reach the network: any call of the real client fails the test.
        $property = new ReflectionProperty(NetLicensingService::class, 'curl');
        $this->originalCurl = $property->getValue(NetLicensingService::getInstance());
        $curl = Mockery::mock(NetLicensingCurl::class)->makePartial();
        $curl->shouldReceive('setHeader', 'removeHeader', 'setTimeout');
        $curl->shouldNotReceive('post');
        $curl->shouldNotReceive('get');
        $property->setValue(NetLicensingService::getInstance(), $curl);
    }

    protected function tearDown(): void
    {
        (new ReflectionProperty(NetLicensingService::class, 'curl'))->setValue(NetLicensingService::getInstance(), $this->originalCurl);
        parent::tearDown();
    }

    private function offline(string $state = 'valid', array $users = [], int $ttl = 5): void
    {
        $this->useFakeLicensing($state, $users, $ttl);
    }

    public function test_the_real_driver_is_used_unless_the_fake_is_chosen(): void
    {
        $this->assertSame(NetLicensing::class, get_class(app('netlicensing')));

        $this->offline();

        $this->assertInstanceOf(FakeLicensing::class, app('netlicensing'));
    }

    public function test_a_valid_answer_opens_the_member_area_without_network_or_account(): void
    {
        $this->offline('valid');
        $user = $this->createUser();

        $this->actingAs($user)->get(route('member.example'))->assertOk();
        $this->get(route('protection.membership'))->assertOk()->assertSee(__('views.membership.state.active'));

        $this->assertTrue($user->hasAccess('MODULE-1'));
        $this->assertNotNull($user->fresh()->protectionValidation->getValidationResult('MODULE-1')['expires']);
    }

    public function test_an_invalid_answer_closes_the_member_area(): void
    {
        $this->offline('invalid');
        $user = $this->createUser();

        $this->actingAs($user)->get(route('member.example'))->assertRedirect();
        $this->get(route('protection.membership.failed'))->assertOk()->assertSee(__('views.membership.state.inactive'));

        $this->assertFalse($user->hasAccess('MODULE-1'));
    }

    public function test_an_expired_licence_is_invalid_and_says_when_it_ended(): void
    {
        $this->offline('expired');
        $user = $this->createUser();

        $this->assertFalse($user->hasAccess('MODULE-1'));

        $result = $user->fresh()->protectionValidation->getValidationResult('MODULE-1');
        $this->assertTrue(now()->isAfter($result['expires']));
        $this->actingAs($user)->get(route('protection.membership.failed'))->assertOk()->assertSee(__('views.membership.state.inactive'));
    }

    public function test_an_error_answer_blocks_access_like_a_real_error(): void
    {
        $this->offline('error');
        $user = $this->createUser();

        $this->expectException(RestException::class);

        $user->hasAccess('MODULE-1');
    }

    public function test_an_error_answer_gives_a_server_error_page_and_no_access(): void
    {
        $this->offline('error');

        $this->actingAs($this->createUser())->get(route('member.example'))->assertInternalServerError();
    }

    public function test_the_answer_can_differ_per_user(): void
    {
        $this->offline('invalid', ['licensed@example.com' => 'valid']);

        $this->assertTrue($this->createUser(['email' => 'licensed@example.com'])->hasAccess('MODULE-1'));
        $this->assertFalse($this->createUser(['email' => 'other@example.com'])->hasAccess('MODULE-1'));
    }

    public function test_the_answer_is_kept_until_it_expires_and_can_be_asked_again(): void
    {
        $this->offline('valid', ['x@example.com' => 'valid'], ttl: 60);
        $user = $this->createUser(['email' => 'x@example.com']);
        $this->assertTrue($user->hasAccess('MODULE-1'));

        config(['protection.fake.users' => ['x@example.com' => 'invalid']]);

        $this->assertTrue($user->fresh()->hasAccess('MODULE-1'));
        $this->assertFalse(protection_validate($user->fresh(), true)->isValid('MODULE-1'));
    }

    public function test_administrators_still_pass_without_a_check(): void
    {
        $this->offline('error');

        $this->actingAs($this->createAdmin())->get(route('protection.membership'))->assertOk();
    }

    public function test_the_shop_link_is_the_one_configured(): void
    {
        $this->offline('invalid');
        config(['protection.fake.shop_url' => 'https://shop.example.com/token']);

        $user = $this->createUser();
        $user->hasAccess('MODULE-1');

        $this->actingAs($user)->get(route('protection.membership.failed'))
            ->assertOk()
            ->assertSee('https://shop.example.com/token');
    }

    public function test_the_fake_refuses_to_run_in_production(): void
    {
        $this->offline();
        $this->app['env'] = 'production';

        $this->actingAs($this->createUser())->get(route('member.example'))->assertInternalServerError();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('NETLICENSING_DRIVER');

        app('netlicensing');
    }

    public function test_a_new_installation_runs_without_a_licensing_account(): void
    {
        $this->assertMatchesRegularExpression('/^NETLICENSING_DRIVER=fake$/m', file_get_contents(base_path('.env.example')));
        // Without the setting, as on installations from before, the service is asked.
        $this->assertStringContainsString("env('NETLICENSING_DRIVER', 'netlicensing')", file_get_contents(config_path('protection.php')));
    }

    public function test_the_answer_per_user_ignores_the_case_of_the_address(): void
    {
        $this->offline('invalid', ['Licensed@Example.com' => 'valid']);

        $this->assertTrue($this->createUser(['email' => 'licensed@example.com'])->hasAccess('MODULE-1'));
    }

    public function test_the_fake_driver_answers_the_features_of_a_pricing_plan(): void
    {
        config(['protection.fake.features' => ['REPORTS' => true, 'EXPORT' => false, 'PROJECTS' => 5]]);
        $this->offline();

        $validation = app('netlicensing')->validate($this->createUser());

        $this->assertTrue($validation->hasFeature('PRICING-1', 'REPORTS'));
        $this->assertFalse($validation->hasFeature('PRICING-1', 'EXPORT'));
        $this->assertSame(5, $validation->quota('PRICING-1', 'PROJECTS'));
        $this->assertSame('Sample plan', $validation->planName('PRICING-1'));
        $this->assertTrue($validation->isValid('MODULE-1'));
    }

    public function test_the_fake_state_applies_to_the_pricing_module(): void
    {
        config(['protection.fake.features' => ['REPORTS' => true]]);
        $this->offline('expired');

        $this->assertFalse(app('netlicensing')->validate($this->createUser())->hasFeature('PRICING-1', 'REPORTS'));
    }

    public function test_no_pricing_answer_without_the_setting(): void
    {
        config(['protection.pricing.product_module_number' => null]);
        $this->offline();

        $this->assertNull(app('netlicensing')->validate($this->createUser())->getValidationResult('PRICING-1'));
    }

    public function test_fake_feature_values_that_mean_false_are_not_included(): void
    {
        config(['protection.fake.features' => ['A' => 'false', 'B' => '0', 'C' => 'true', 'D' => 3]]);
        $this->offline();

        $validation = app('netlicensing')->validate($this->createUser());

        $this->assertFalse($validation->hasFeature('PRICING-1', 'A'));
        $this->assertFalse($validation->hasFeature('PRICING-1', 'B'));
        $this->assertTrue($validation->hasFeature('PRICING-1', 'C'));
        $this->assertSame(3, $validation->quota('PRICING-1', 'D'));
    }
}
