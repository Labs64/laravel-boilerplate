<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

/**
 * The example of a feature behind a licence (see .claude/skills/add-licensed-feature).
 * Delete this test with the example.
 */
class LicensedExampleTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    public function test_guests_are_sent_to_sign_in(): void
    {
        $this->get(route('member.example'))->assertRedirect(route('login'));
    }

    public function test_a_licensed_user_opens_the_example(): void
    {
        $this->useFakeLicensing('valid');
        $user = $this->createUser(['name' => 'Jane Example']);

        $this->actingAs($user)->get(route('member.example'))
            ->assertOk()
            ->assertSee(__('views.example.header'))
            ->assertSee('Jane Example')
            // The Blade directive shows the part for members.
            ->assertSee(__('views.example.members_only'));
    }

    public function test_a_user_without_a_licence_is_sent_to_the_page_that_says_so(): void
    {
        $this->useFakeLicensing('invalid');
        $user = $this->createUser();

        $response = $this->actingAs($user)->get(route('member.example'));

        $response->assertRedirect();
        $this->assertStringStartsWith(route('protection.membership.failed'), $response->headers->get('Location'));
    }

    public function test_a_failed_check_blocks_the_example(): void
    {
        $this->useFakeLicensing('error');

        $this->actingAs($this->createUser())->get(route('member.example'))->assertInternalServerError();
    }

    public function test_administrators_do_not_need_a_licence(): void
    {
        $this->useFakeLicensing('invalid');

        $this->actingAs($this->createAdmin())->get(route('member.example'))->assertOk();
    }
}
