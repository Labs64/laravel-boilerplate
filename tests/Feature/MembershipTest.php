<?php

namespace Tests\Feature;

use App\Models\Protection\ProtectionShopToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class MembershipTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The offline driver stands in for NetLicensing; the stored answers are the real cache.
        $this->useFakeLicensing();
        config(['protection.fake.shop_url' => 'https://shop.example.com/token']);
    }

    private function membershipUrl(): string
    {
        // The route reads the module number when routes are registered.
        return route('protection.membership');
    }

    public function test_the_return_from_the_shop_on_a_local_installation_comes_back_to_the_application(): void
    {
        config(['app.url' => 'http://localhost:8080', 'protection.defaults.shop.local_return_host' => 'localtest.me']);

        $this->get('http://localtest.me:8080/membership/clear-cache?dest=http%3A%2F%2Flocalhost%3A8080%2Fmembership')
            ->assertRedirect('http://localhost:8080/membership/clear-cache?dest=http%3A%2F%2Flocalhost%3A8080%2Fmembership');
    }

    public function test_the_return_host_is_answered_normally_when_the_application_is_public(): void
    {
        config(['app.url' => 'https://app.example.com', 'protection.defaults.shop.local_return_host' => 'localtest.me']);

        $this->get('http://localtest.me/login')->assertOk();
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get($this->membershipUrl())->assertRedirect(route('login'));
    }

    public function test_administrators_always_have_access(): void
    {
        $this->actingAs($this->createAdmin())->get($this->membershipUrl())
            ->assertOk()
            ->assertSee(__('views.membership.state.not_required'))
            ->assertDontSee('https://shop.example.com/token');
    }

    public function test_a_user_without_a_valid_plan_sees_so_and_may_buy_one(): void
    {
        $user = $this->createUser();
        $this->cacheValidation($user, false);

        $this->actingAs($user)->get($this->membershipUrl())
            ->assertOk()
            ->assertSee(__('views.membership.state.inactive'))
            ->assertSee(__('views.membership.shop.buy'))
            ->assertSee('https://shop.example.com/token');
    }

    public function test_an_area_for_members_sends_a_user_without_a_valid_plan_to_the_access_denied_page(): void
    {
        $user = $this->createUser();
        $this->cacheValidation($user, false);

        $response = $this->actingAs($user)->get(route('member.example'));

        $response->assertRedirect();
        $this->assertStringStartsWith(route('protection.membership.failed'), $response->headers->get('Location'));
        $this->get($response->headers->get('Location'))->assertOk()->assertSee(__('views.membership.page.denied'));
    }

    public function test_access_denied_page_offers_the_shop(): void
    {
        $user = $this->createUser();
        $this->cacheValidation($user, false);

        $this->actingAs($user)->get(route('protection.membership.failed'))
            ->assertOk()
            ->assertSee('https://shop.example.com/token');
    }

    public function test_the_shop_returns_to_a_path_so_that_the_address_holds_no_host(): void
    {
        // NetLicensing refuses a return address with "localhost" anywhere in it, the query included.
        $returns = [];
        $licensing = \Mockery::mock(app('netlicensing'));
        $licensing->shouldReceive('createShopToken')->andReturnUsing(function ($user, $success, $cancel) use (&$returns) {
            $returns[] = [$success, $cancel];

            return new ProtectionShopToken(['shop_url' => 'https://shop.example.com/token']);
        });
        $this->app->instance('netlicensing', $licensing);
        $user = $this->createUser();
        $this->cacheValidation($user, false);

        $this->actingAs($user)->get(route('protection.membership.failed', ['dest' => url('/member/example')]))->assertOk();

        $this->assertSame([
            [URL::signedRoute('protection.membership.clear_validation_cache', ['dest' => '/member/example']), url('/member/example')],
        ], $returns);
    }

    public function test_clearing_the_cache_removes_the_validation_and_follows_a_local_destination(): void
    {
        $user = $this->createUser();
        $this->cacheValidation($user, true);

        $this->actingAs($user)
            ->get(URL::signedRoute('protection.membership.clear_validation_cache', ['dest' => url('/membership')]))
            ->assertRedirect(url('/membership'));

        $this->assertDatabaseCount('protection_validations', 0);
    }

    public function test_an_unsigned_link_follows_the_destination_but_keeps_the_validation(): void
    {
        // Any page could embed the address; only the link given to the shop clears anything.
        $user = $this->createUser();
        $this->cacheValidation($user, true);

        $this->actingAs($user)
            ->get(route('protection.membership.clear_validation_cache', ['dest' => url('/membership')]))
            ->assertRedirect(url('/membership'));

        $this->assertDatabaseCount('protection_validations', 1);
    }

    public function test_clearing_the_cache_does_not_redirect_to_other_sites(): void
    {
        $this->actingAs($this->createUser())
            ->get(route('protection.membership.clear_validation_cache', ['dest' => 'https://evil.example.org/']))
            ->assertRedirect('/');
    }

    public function test_checking_the_plan_says_when_it_was_checked(): void
    {
        $user = $this->createUser();
        $this->cacheValidation($user, true);

        $this->actingAs($user)->post(route('protection.membership.check'))
            ->assertRedirect(route('protection.membership'))
            ->assertSessionHas('flash_success', fn (string $message) => str_contains($message, 'Checked with NetLicensing'));
    }

    public function test_the_plan_card_lists_the_features_of_the_plan(): void
    {
        $this->useFakeLicensing();
        config(['protection.fake.features' => ['REPORTS' => true, 'EXPORT' => false, 'PROJECTS' => 5, 'SEATS' => -1]]);

        $this->actingAs($this->createUser())->get(route('home'))
            ->assertOk()
            ->assertSee('Sample plan')
            ->assertSeeInOrder(['Reports', __('views.membership.included')])
            ->assertSeeInOrder(['Export', __('views.membership.not_included')])
            ->assertSeeInOrder(['Projects', __('views.membership.up_to', ['count' => 5])])
            ->assertSeeInOrder(['Seats', __('views.membership.unlimited')]);
    }

    public function test_no_feature_list_without_the_pricing_module(): void
    {
        $this->useFakeLicensing();
        config(['protection.pricing.product_module_number' => null]);

        $this->actingAs($this->createUser())->get(route('home'))
            ->assertOk()
            ->assertDontSee(__('views.membership.features'));
    }

    public function test_the_retired_demo_product_is_named_to_administrators(): void
    {
        config(['protection.driver' => 'netlicensing', 'protection.product_number' => 'LB-DEMO', 'protection.plans' => [['name' => 'Gold', 'price' => 1, 'currency' => 'EUR']]]);

        $this->actingAs($this->createAdmin())->get(route('admin.membership'))
            ->assertOk()
            ->assertSee(__('views.membership.connection.demo'));
    }

    public function test_the_connection_card_says_what_answers_without_showing_the_key(): void
    {
        config(['protection.driver' => 'netlicensing', 'protection.connection.api_key' => 'secret-key-123', 'protection.product_number' => 'P-OWN']);

        $this->actingAs($this->createAdmin())->get(route('admin.membership'))
            ->assertSee(__('views.membership.admin.mode.own'))
            ->assertSee(__('views.membership.admin.api_key_set'))
            ->assertSee('P-OWN')
            ->assertDontSee('secret-key-123');

        config(['protection.product_number' => 'LB-DEMO']);
        $this->get(route('admin.membership'))->assertSee(__('views.membership.admin.mode.demo'))->assertDontSee('Retired demo');
    }
}
