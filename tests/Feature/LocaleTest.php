<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_language_can_be_chosen_when_more_than_one_is_configured(): void
    {
        config(['app.locales' => 'de']);

        $this->get('/')->assertOk()->assertSee('name="locale"', false);

        $this->post(route('locale.update'), ['locale' => 'de'])
            ->assertRedirect()
            ->assertSessionHas('session.locale', 'de');
    }

    public function test_only_the_configured_languages_are_accepted(): void
    {
        $this->post(route('locale.update'), ['locale' => 'fr'])
            ->assertSessionHasErrors('locale');
    }

    public function test_the_switcher_is_hidden_with_one_language(): void
    {
        config(['app.locales' => '']);

        $this->get('/')->assertOk()->assertDontSee('name="locale"', false);
    }

    public function test_a_right_to_left_language_turns_the_page(): void
    {
        config(['app.locales' => 'ar']);

        $this->withSession(['session.locale' => 'ar'])->get('/')->assertOk()->assertSee('lang="ar" dir="rtl"', false);
    }

    public function test_other_languages_read_left_to_right(): void
    {
        config(['app.locales' => 'ar']);

        $this->withSession(['session.locale' => 'en'])->get('/')->assertOk()->assertSee('lang="en" dir="ltr"', false);
    }
}
