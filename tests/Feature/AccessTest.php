<?php

namespace Tests\Feature;

use App\Models\Auth\Role\Role;
use App\Support\Access;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

/**
 * Access is decided in two steps: a role grants the permission, and where the
 * permission names a NetLicensing module, a valid licence entitles the user.
 */
class AccessTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    public function test_a_permission_without_an_entitlement_follows_the_roles(): void
    {
        $user = $this->createUser();
        $decision = app(Access::class)->decide($user, 'announcements.view');

        $this->assertTrue($decision['allowed']);
        $this->assertSame(['authenticated'], $decision['roles']);
        $this->assertNull($decision['module']);
        $this->assertSame('granted', $decision['reason']);

        $this->assertSame('no_role', app(Access::class)->decide($user, 'users.manage')['reason']);
    }

    public function test_a_guarded_permission_also_needs_a_valid_licence(): void
    {
        $valid = $this->createUser();
        $this->cacheValidation($valid, true);
        $expired = $this->createUser();
        $this->cacheValidation($expired, false);

        $this->assertSame('entitled', app(Access::class)->decide($valid, 'members.view')['reason']);
        $this->assertTrue(app(Access::class)->decide($valid, 'members.view')['allowed']);

        $decision = app(Access::class)->decide($expired, 'members.view');
        $this->assertFalse($decision['allowed']);
        $this->assertSame('MODULE-1', $decision['module']);
        $this->assertSame('needs_plan', $decision['reason']);
    }

    public function test_without_the_role_the_licence_is_not_even_asked(): void
    {
        $user = $this->createUser([], ['plain']);

        // No cached answer and no fake: asking NetLicensing would fail the test.
        $this->assertSame('no_role', app(Access::class)->decide($user, 'members.view')['reason']);
    }

    public function test_an_unanswered_licence_check_blocks(): void
    {
        config(['protection.membership.product_module_number' => 'MODULE-1']);
        $user = $this->createUser();

        $decision = app(Access::class)->decide($user, 'members.view');

        $this->assertFalse($decision['allowed']);
        $this->assertSame('unverified', $decision['reason']);
    }

    public function test_administrators_have_everything_and_need_no_plan(): void
    {
        $decision = app(Access::class)->decide($this->createAdmin(), 'members.view');

        $this->assertTrue($decision['allowed']);
        $this->assertSame('administrator', $decision['reason']);
    }

    public function test_the_members_area_asks_for_the_permission_before_the_licence(): void
    {
        $this->cacheValidation($user = $this->createUser([], ['plain']), true);

        $this->actingAs($user)->get(route('member.example'))->assertForbidden();

        $members = Role::create(['name' => 'members']);
        $members->forceFill(['permissions' => ['members.view']])->save();
        $user->roles()->attach($members);
        $this->actingAs($user->fresh())->get(route('member.example'))->assertOk();
    }

    public function test_a_user_page_explains_each_decision(): void
    {
        $user = $this->createUser(['email' => 'reader@example.com']);
        $this->cacheValidation($user, false);

        $this->actingAs($this->createAdmin())->get(route('admin.users.show', $user))
            ->assertOk()
            ->assertSee(__('views.admin.access.title'))
            ->assertSee(__('views.admin.access.reason.granted'))
            ->assertSee(__('views.admin.access.reason.needs_plan'))
            ->assertSee(__('views.admin.access.reason.no_role'));
    }

    public function test_home_marks_an_area_that_needs_a_plan(): void
    {
        $user = $this->createUser();
        $this->cacheValidation($user, false);

        $this->actingAs($user)->get(route('home'))->assertSee(__('views.home.needs_plan'));
    }

    /** Announcements open only with the REPORTS feature of the Pricing Table plan, in test mode. */
    private function announcementsNeedFeature(array $features, string $state = 'valid'): void
    {
        $this->useFakeLicensing($state);
        config([
            'protection.fake.features' => $features,
            'permissions.entitlements' => ['announcements.view' => ['protection.pricing.product_module_number', 'REPORTS']]
                + config('permissions.entitlements'),
        ]);
    }

    public function test_a_feature_entitlement_refuses_a_plan_without_the_feature(): void
    {
        $this->announcementsNeedFeature(['REPORTS' => false]);

        $decision = app(Access::class)->decide($this->createUser(), 'announcements.view');

        $this->assertFalse($decision['allowed']);
        $this->assertSame('needs_plan', $decision['reason']);
        $this->assertSame('PRICING-1', $decision['module']);
        $this->assertSame('REPORTS', $decision['feature']);
    }

    public function test_a_feature_entitlement_allows_a_plan_with_the_feature(): void
    {
        $this->announcementsNeedFeature(['REPORTS' => true]);

        $decision = app(Access::class)->decide($this->createUser(), 'announcements.view');

        $this->assertTrue($decision['allowed']);
        $this->assertSame('entitled', $decision['reason']);
        $this->assertTrue($this->createUser()->hasPermission('announcements.view'));
    }

    public function test_a_feature_entitlement_without_its_module_refuses(): void
    {
        $this->announcementsNeedFeature(['REPORTS' => true]);
        config(['protection.pricing.product_module_number' => null]);

        $decision = app(Access::class)->decide($this->createUser(), 'announcements.view');

        $this->assertFalse($decision['allowed']);
        $this->assertSame('needs_plan', $decision['reason']);
    }

    public function test_administrators_and_licensing_off_apply_to_features(): void
    {
        $this->announcementsNeedFeature(['REPORTS' => true]);

        $this->assertTrue(app(Access::class)->decide($this->createAdmin(), 'announcements.view')['allowed']);

        config(['protection.enabled' => false]);
        $this->assertFalse(app(Access::class)->decide($this->createUser(), 'announcements.view')['allowed']);
    }

    public function test_a_module_entitlement_is_unchanged_by_features(): void
    {
        $this->announcementsNeedFeature([]);

        $decision = app(Access::class)->decide($this->createUser(), 'members.view');

        $this->assertTrue($decision['allowed']);
        $this->assertNull($decision['feature']);
    }

    public function test_an_unanswered_feature_check_blocks(): void
    {
        $this->announcementsNeedFeature(['REPORTS' => true], 'error');

        $this->assertSame('unverified', app(Access::class)->decide($this->createUser(), 'announcements.view')['reason']);
    }

    public function test_a_user_page_names_the_missing_feature(): void
    {
        $this->announcementsNeedFeature(['REPORTS' => false]);
        $user = $this->createUser();

        $this->actingAs($this->createAdmin())->get(route('admin.users.show', $user))
            ->assertOk()
            ->assertSee(__('views.admin.access.reason.needs_feature', ['feature' => 'Reports']));
    }

    public function test_a_role_exempt_from_licensing_passes_a_feature_of_an_unconfigured_module(): void
    {
        $this->announcementsNeedFeature(['REPORTS' => true]);
        config(['protection.pricing.product_module_number' => null, 'protection.except_roles' => ['administrator', 'authenticated']]);

        $this->assertTrue(app(Access::class)->decide($this->createUser(), 'announcements.view')['allowed']);
    }
}
