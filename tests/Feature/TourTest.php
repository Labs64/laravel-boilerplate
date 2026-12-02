<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class TourTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    /** The tour of a page, as the page hands it to the script. */
    private function stepsOf(string $path): array
    {
        preg_match('/data-steps="([^"]*)"/', $this->get($path)->assertOk()->getContent(), $found);

        return json_decode(html_entity_decode($found[1]), true);
    }

    public function test_pages_with_a_tour_offer_it(): void
    {
        $this->actingAs($this->createAdmin());

        foreach (['/home' => 'home', '/admin' => 'dashboard', '/admin/users' => 'users', '/admin/roles' => 'roles', '/admin/permissions' => 'permissions', '/account' => 'account'] as $path => $tour) {
            $this->get($path)->assertOk()
                ->assertSee('guided-tour')
                ->assertSee('data-tour="'.$tour.'"', false);
        }
    }

    public function test_a_page_without_a_tour_has_no_tour_button(): void
    {
        $this->actingAs($this->createAdmin())
            ->get('/admin/membership')->assertOk()
            ->assertDontSee('guided-tour');
    }

    public function test_a_user_who_is_not_an_administrator_has_the_tour_of_the_account_page(): void
    {
        $this->actingAs($this->createUser())
            ->get('/account')->assertOk()
            ->assertSee('data-tour="account"', false);
    }

    public function test_every_tour_ends_with_the_credit_for_guidechimp(): void
    {
        $this->actingAs($this->createAdmin());

        foreach (['/home', '/admin', '/admin/users', '/admin/roles', '/admin/permissions', '/account'] as $path) {
            $steps = $this->stepsOf($path);

            $this->assertGreaterThan(3, count($steps), $path);
            $this->assertSame(__('views.tour.about.title'), end($steps)['title'], $path);
        }
    }

    public function test_a_beacon_points_at_two_factor_authentication_while_it_is_off(): void
    {
        $this->actingAs($this->createUser());

        preg_match('/data-beacons="([^"]*)"/', $this->get('/home')->assertOk()->getContent(), $found);
        $beacons = json_decode(html_entity_decode($found[1]), true);

        $this->assertSame(['#home-security'], array_column($beacons, 'element'));
    }

    public function test_each_page_has_its_own_steps(): void
    {
        $this->actingAs($this->createAdmin());

        $titles = fn (string $path) => array_column($this->stepsOf($path), 'title');

        $this->assertContains(__('views.tour.dashboard.summary.title'), $titles('/admin'));
        $this->assertNotContains(__('views.tour.dashboard.summary.title'), $titles('/admin/users'));
        $this->assertContains(__('views.tour.users.search.title'), $titles('/admin/users'));
        $this->assertContains(__('views.tour.account.password.title'), $titles('/account'));
    }

    public function test_finishing_a_tour_is_remembered_for_that_user_only(): void
    {
        $user = $this->createUser();
        $other = $this->createUser();
        $updated = $user->updated_at;

        $this->actingAs($user)->post(route('tours.complete', 'account'))->assertNoContent();
        $this->post(route('tours.complete', 'account'))->assertNoContent();

        $this->assertTrue($user->fresh()->hasCompletedTour('account'));
        $this->assertSame(['account'], $user->fresh()->completed_tours);
        $this->assertFalse($user->fresh()->hasCompletedTour('users'));
        $this->assertFalse($other->fresh()->hasCompletedTour('account'));
        $this->assertTrue($updated->equalTo($user->fresh()->updated_at));
    }

    public function test_a_finished_tour_is_marked_on_the_page(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)->get('/account')->assertDontSee('data-completed');

        $this->post(route('tours.complete', 'account'));

        $this->get('/account')->assertSee('data-completed');
    }

    public function test_guests_cannot_finish_a_tour(): void
    {
        $this->post(route('tours.complete', 'account'))->assertRedirect(route('login'));
    }

    public function test_a_tour_needs_a_plain_name_and_a_user_keeps_a_limited_number(): void
    {
        $user = $this->createUser();
        $this->actingAs($user);

        $this->post('/tours/Not_A_Plain-Name')->assertNotFound();

        foreach (range(1, 60) as $number) {
            $this->post("/tours/tour-{$number}")->assertNoContent();
        }

        $this->assertCount(50, $user->fresh()->completed_tours);
    }
}
