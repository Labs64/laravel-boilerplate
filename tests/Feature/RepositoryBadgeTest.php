<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class RepositoryBadgeTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        config(['app.repository' => 'https://github.com/Labs64/laravel-boilerplate', 'app.repository_badge' => true]);
    }

    public function test_the_top_bar_links_to_the_repository_with_its_stars(): void
    {
        Http::fake(['api.github.com/repos/Labs64/laravel-boilerplate' => Http::response(['stargazers_count' => 1234])]);

        $this->actingAs($this->createUser())->get(route('home'))
            ->assertSee('class="repo-badge"', false)
            ->assertSee('href="https://github.com/Labs64/laravel-boilerplate"', false)
            ->assertSee('1.2k');

        // Asked once, then kept.
        $this->get(route('home'));
        Http::assertSentCount(1);
    }

    public function test_the_badge_stays_without_a_count_when_github_does_not_answer(): void
    {
        Http::fake(['api.github.com/*' => Http::response([], 500)]);

        $this->actingAs($this->createUser())->get(route('home'))
            ->assertOk()
            ->assertSee('class="repo-badge"', false)
            ->assertDontSee('class="repo-badge-count"', false);
    }

    public function test_the_badge_can_be_switched_off(): void
    {
        Http::fake();
        config(['app.repository_badge' => false]);

        $this->actingAs($this->createUser())->get(route('home'))->assertDontSee('class="repo-badge"', false);
        Http::assertNothingSent();
    }
}
