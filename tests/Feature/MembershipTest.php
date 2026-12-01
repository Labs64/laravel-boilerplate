<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_guests_are_sent_to_login(): void
    {
        $this->get($this->membershipUrl())->assertRedirect(route('login'));
    }

    public function test_administrators_always_have_access(): void
    {
        $this->actingAs($this->createAdmin())->get($this->membershipUrl())->assertOk()->assertSee('confirmed');
    }

    public function test_user_without_a_valid_license_is_redirected(): void
    {
        $user = $this->createUser();
        $this->cacheValidation($user, false);

        $response = $this->actingAs($user)->get($this->membershipUrl());

        $response->assertRedirect();
        $this->assertStringStartsWith(route('protection.membership.failed'), $response->headers->get('Location'));
    }

    public function test_access_denied_page_offers_the_shop(): void
    {
        $user = $this->createUser();
        $this->cacheValidation($user, false);

        $this->actingAs($user)->get(route('protection.membership.failed'))
            ->assertOk()
            ->assertSee('https://shop.example.com/token');
    }

    public function test_clearing_the_cache_removes_the_validation_and_follows_a_local_destination(): void
    {
        $user = $this->createUser();
        $this->cacheValidation($user, true);

        $this->actingAs($user)
            ->get(route('protection.membership.clear_validation_cache', ['dest' => url('/membership')]))
            ->assertRedirect(url('/membership'));

        $this->assertDatabaseCount('protection_validations', 0);
    }

    public function test_clearing_the_cache_does_not_redirect_to_other_sites(): void
    {
        $this->actingAs($this->createUser())
            ->get(route('protection.membership.clear_validation_cache', ['dest' => 'https://evil.example.org/']))
            ->assertRedirect('/');
    }
}
