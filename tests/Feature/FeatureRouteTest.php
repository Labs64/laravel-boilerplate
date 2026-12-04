<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

/**
 * A route behind one feature of a Pricing Table plan:
 * protection:{module},{failed route},{feature}.
 */
class FeatureRouteTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'auth', 'protection:PRICING-1,protection.membership.failed,REPORTS'])
            ->get('/test-reports', fn () => 'reports');
    }

    public function test_a_plan_with_the_feature_opens_the_route(): void
    {
        $this->useFakeLicensing();
        config(['protection.fake.features' => ['REPORTS' => true]]);

        $this->actingAs($this->createUser())->get('/test-reports')->assertOk()->assertSee('reports');
    }

    public function test_a_plan_without_the_feature_is_sent_to_the_page_that_says_so(): void
    {
        $this->useFakeLicensing();
        config(['protection.fake.features' => ['REPORTS' => false]]);

        $response = $this->actingAs($this->createUser())->get('/test-reports');

        $response->assertRedirect();
        $this->assertStringStartsWith(route('protection.membership.failed'), $response->headers->get('Location'));
    }

    public function test_a_valid_subscription_without_the_feature_stays_on_the_page_that_names_it(): void
    {
        $this->useFakeLicensing();
        config(['protection.fake.features' => ['REPORTS' => false]]);

        $this->actingAs($this->createUser())->followingRedirects()->get('/test-reports')
            ->assertOk()
            ->assertSee(__('views.membership.page.denied_feature', ['feature' => 'Reports']));
    }

    public function test_an_unconfigured_module_does_not_bounce_back(): void
    {
        $this->useFakeLicensing();
        Route::middleware(['web', 'auth', 'protection:,protection.membership.failed,REPORTS'])->get('/test-empty', fn () => 'x');

        $this->actingAs($this->createUser())->followingRedirects()->get('/test-empty')
            ->assertOk()
            ->assertSee(__('views.membership.page.denied_feature', ['feature' => 'Reports']));
    }

    public function test_the_refusal_page_shows_the_missing_feature_an_upgrade_and_a_way_back(): void
    {
        $this->useFakeLicensing();
        config(['protection.fake.features' => ['REPORTS' => false, 'PROJECTS' => 5]]);

        $this->actingAs($this->createUser())->followingRedirects()->get('/test-reports')
            ->assertOk()
            ->assertSee('membership-feature-missing', false)
            ->assertSeeInOrder(['Reports', __('views.membership.not_included')])
            ->assertSee(__('views.membership.shop.upgrade', ['feature' => 'Reports']))
            ->assertDontSee(__('views.membership.shop.extend'))
            ->assertSee(__('views.membership.page.back_home'))
            ->assertSee(route('home'), false)
            ->assertSee(__('views.membership.shop.upgrade_keeps'))
            ->assertSee('<h1 class="page-title">'.__('views.membership.page.denied_title', ['feature' => 'Reports']), false);
    }
}
