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

    public function test_the_example_explains_each_check_and_where_to_continue(): void
    {
        $this->useFakeLicensing('valid');
        $user = $this->createUser(['name' => 'Jane Example']);

        $this->actingAs($user)->get(route('member.example'))
            ->assertOk()
            // Why the user may open it: signed in, a role, a plan.
            ->assertSee(__('views.example.check.signed_in', ['name' => 'Jane Example']))
            ->assertSee(e(__('views.example.check.role', ['roles' => 'authenticated', 'permission' => 'members.view'])), false)
            ->assertSee(__('views.example.check.plan'))
            // How it is built, with the files to look at.
            ->assertSee('routes/web.php')
            ->assertSee("'protection:'.config('protection.membership.product_module_number')", false)
            ->assertSee('@protection', false)
            // Where to continue.
            ->assertSee(config('protection.guide_url'), false)
            ->assertSee(route('protection.membership'), false)
            ->assertSee('.claude/skills/add-licensed-feature');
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
