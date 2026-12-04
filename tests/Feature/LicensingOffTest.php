<?php

namespace Tests\Feature;

use App\Models\Auth\Role\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

/**
 * With licensing off (NETLICENSING_ENABLED=false) the application is a plain
 * portal: no plan is shown anywhere, and what needs a plan stays closed.
 */
class LicensingOffTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['protection.enabled' => false]);
        Http::preventStrayRequests();
    }

    private function memberWithEverything()
    {
        $user = $this->createUser();
        Role::where('name', 'authenticated')->first()->forceFill(['permissions' => ['announcements.view', 'members.view']])->save();

        return $user;
    }

    public function test_nothing_that_needs_a_plan_is_granted_and_netlicensing_is_not_asked(): void
    {
        $user = $this->memberWithEverything();

        $this->assertFalse($user->hasAccess('MODULE-1'));
        $this->actingAs($user)->get(route('member.example'))->assertNotFound();
    }

    public function test_administrators_still_pass(): void
    {
        $this->assertTrue($this->createAdmin()->hasAccess('MODULE-1'));
    }

    public function test_home_shows_no_plan_and_no_area_that_needs_one(): void
    {
        $this->actingAs($this->memberWithEverything())->get(route('home'))
            ->assertOk()
            ->assertDontSee('id="home-membership"', false)
            ->assertDontSee(route('member.example'), false)
            ->assertDontSee(route('protection.membership'), false)
            ->assertSee(route('announcements'), false);
    }

    public function test_the_account_page_shows_no_plan(): void
    {
        $this->actingAs($this->createUser())->get(route('account'))
            ->assertOk()
            ->assertDontSee('id="account-membership"', false);
    }

    public function test_the_membership_pages_do_not_exist(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)->get(route('protection.membership'))->assertNotFound();
        $this->actingAs($user)->post(route('protection.membership.check'))->assertNotFound();
        $this->actingAs($this->createAdmin())->get(route('admin.membership'))->assertNotFound();
    }

    public function test_the_dashboard_has_no_plan_count_or_membership_link(): void
    {
        $this->actingAs($this->createAdmin())->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee(__('views.admin.dashboard.memberships'))
            ->assertDontSee(route('admin.membership'), false);
    }

    public function test_the_doctor_says_licensing_is_off_and_checks_nothing_else(): void
    {
        $this->artisan('app:doctor')
            ->expectsOutputToContain('Licensing: off')
            ->doesntExpectOutputToContain('NetLicensing (optional)')
            ->assertSuccessful();
    }

    public function test_the_dashboard_offers_administrators_the_setup_guide(): void
    {
        $this->actingAs($this->createAdmin())->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(__('views.admin.dashboard.licensing_off'))
            ->assertSee(config('protection.guide_url'));

        config(['protection.enabled' => true]);
        $this->actingAs($this->createAdmin())->get(route('admin.dashboard'))
            ->assertDontSee(__('views.admin.dashboard.licensing_off'));
    }
}
