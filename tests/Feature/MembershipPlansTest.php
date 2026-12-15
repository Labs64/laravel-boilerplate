<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Exceptions;
use Mockery;
use NetLicensing\NetLicensingCurl;
use NetLicensing\NetLicensingService;
use NetLicensing\RestException;
use ReflectionProperty;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

/**
 * The member area shows the licence, the plans, and lets the user check again.
 */
class MembershipPlansTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        config(['protection.plans' => []]);
    }

    public function test_the_page_shows_the_plans_with_their_prices(): void
    {
        $this->useFakeLicensing('invalid');
        config(['protection.fake.plans' => [['name' => 'Gold', 'price' => 49.5, 'currency' => 'EUR']]]);
        $user = $this->createUser();
        $user->hasAccess('MODULE-1');

        $this->actingAs($user)->get(route('protection.membership.failed'))
            ->assertOk()
            ->assertSee('Gold')
            ->assertSee('49.50')
            ->assertSee('EUR');
    }

    public function test_plans_written_in_the_configuration_are_used_without_asking_the_service(): void
    {
        $this->useFakeLicensing('invalid');
        config(['protection.fake.plans' => [['name' => 'FromService', 'price' => 1, 'currency' => 'EUR']]]);
        config(['protection.plans' => [['name' => 'Own plan', 'description' => 'Everything', 'price' => 9, 'currency' => 'USD']]]);
        $user = $this->createUser();
        $user->hasAccess('MODULE-1');

        $this->actingAs($user)->get(route('protection.membership.failed'))
            ->assertSee('Own plan')
            ->assertSee('Everything')
            ->assertDontSee('FromService');
    }

    public function test_a_key_that_may_not_read_the_plans_is_explained_to_those_who_manage_memberships(): void
    {
        [$curl, $restore] = $this->transport(403);
        $user = $this->createUserWithPermissions(['membership.manage']);
        $this->cacheValidation($user, false);

        try {
            $this->actingAs($user)->get(route('protection.membership.failed'))
                ->assertOk()
                ->assertSee(__('views.membership.plans.forbidden'));

            $member = $this->createUser();
            $this->cacheValidation($member, false);
            $this->actingAs($member)->get(route('protection.membership.failed'))
                ->assertOk()
                ->assertDontSee(__('views.membership.plans.forbidden'));
        } finally {
            $restore();
        }
    }

    public function test_plans_that_cannot_be_loaded_do_not_break_the_page(): void
    {
        Exceptions::fake();
        [$curl, $restore] = $this->transport(500);
        $user = $this->createUserWithPermissions(['membership.manage']);
        $this->cacheValidation($user, false);

        try {
            $this->actingAs($user)->get(route('protection.membership.failed'))
                ->assertOk()
                ->assertSee(__('views.membership.plans.unavailable'));

            Exceptions::assertReported(RestException::class);
        } finally {
            $restore();
        }
    }

    public function test_plans_that_cannot_be_reached_do_not_break_the_page(): void
    {
        Exceptions::fake();
        $property = new ReflectionProperty(NetLicensingService::class, 'curl');
        $original = $property->getValue(NetLicensingService::getInstance());
        $curl = Mockery::mock(NetLicensingCurl::class)->makePartial();
        $curl->shouldReceive('setHeader', 'removeHeader', 'setTimeout');
        $curl->shouldReceive('get', 'post')->andThrow(new \ErrorException('Could not resolve host'));
        $property->setValue(NetLicensingService::getInstance(), $curl);
        $user = $this->createUserWithPermissions(['membership.manage']);
        $this->cacheValidation($user, false);

        try {
            $this->actingAs($user)->get(route('protection.membership.failed'))
                ->assertOk()
                ->assertSee(__('views.membership.plans.unavailable'));
        } finally {
            $property->setValue(NetLicensingService::getInstance(), $original);
        }
    }

    public function test_the_user_checks_the_licence_again(): void
    {
        $this->useFakeLicensing('valid');
        $user = $this->createUser();
        $this->cacheValidation($user, false);
        $this->assertFalse($user->fresh()->hasAccess('MODULE-1'));

        $this->actingAs($user)->post(route('protection.membership.check'))
            ->assertRedirect(route('protection.membership'));

        $this->assertTrue($user->fresh()->hasAccess('MODULE-1'));
        $this->get(route('protection.membership'))->assertOk()->assertSee(__('views.membership.state.active'));
    }

    public function test_a_failed_check_is_reported_and_keeps_the_stored_answer(): void
    {
        Exceptions::fake();
        $this->useFakeLicensing('error');
        $user = $this->createUser();
        $this->cacheValidation($user, true);

        $this->actingAs($user)->from('/membership')->post(route('protection.membership.check'))
            ->assertRedirect('/membership')
            ->assertSessionHas('flash_danger', __('views.membership.page.check_failed'));

        Exceptions::assertReported(RestException::class);
        $this->assertTrue($user->fresh()->protectionValidation->isValid('MODULE-1'));
    }

    public function test_checking_again_is_for_signed_in_users_and_is_limited(): void
    {
        $this->useFakeLicensing('valid');
        $this->post(route('protection.membership.check'))->assertRedirect(route('login'));

        $this->actingAs($this->createUser());
        foreach (range(1, 6) as $attempt) {
            $this->post(route('protection.membership.check'))->assertRedirect();
        }

        $this->post(route('protection.membership.check'))->assertStatus(429);
    }

    public function test_the_page_offers_to_check_again_and_warns_before_the_licence_ends(): void
    {
        $this->useFakeLicensing('valid');
        $user = $this->createUser();
        $this->cacheValidation($user, true, now()->addDays(5)->toIso8601String());

        $this->actingAs($user)->get(route('protection.membership'))
            ->assertOk()
            ->assertSee(route('protection.membership.check'), false)
            ->assertSee(trans_choice('views.membership.page.expires_soon', 5, ['days' => 5]));
    }

    public function test_no_warning_is_shown_for_a_licence_that_lasts(): void
    {
        $this->useFakeLicensing('valid');
        $user = $this->createUser();
        $this->cacheValidation($user, true, now()->addYear()->toIso8601String());

        $this->actingAs($user)->get(route('protection.membership'))
            ->assertDontSee(__('views.membership.page.expires_soon', ['days' => 365]));
    }

    /** NetLicensing answers every request with this status. */
    private function transport(int $status): array
    {
        $property = new ReflectionProperty(NetLicensingService::class, 'curl');
        $original = $property->getValue(NetLicensingService::getInstance());
        $curl = Mockery::mock(NetLicensingCurl::class)->makePartial();
        $curl->shouldReceive('setHeader', 'removeHeader', 'setTimeout');
        $curl->shouldReceive('get', 'post')->andReturnUsing(function () use ($curl, $status) {
            $curl->httpStatusCode = $status;

            return (object) [];
        });
        $curl->shouldReceive('toArray')->andReturn(['httpStatusCode' => $status]);
        $property->setValue(NetLicensingService::getInstance(), $curl);

        return [$curl, fn () => $property->setValue(NetLicensingService::getInstance(), $original)];
    }
}
