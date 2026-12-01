<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    public function test_sample_accounts_are_hidden_unless_switched_on(): void
    {
        config(['app.show_sample_users' => false]);

        $this->get('/')->assertOk()->assertDontSee('admin.laravel@labs64.com');
    }

    public function test_setup_does_not_create_sample_accounts_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('app:setup')->assertSuccessful();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_welcome_page_shows_the_application_name_sample_users_and_guest_links(): void
    {
        config(['app.show_sample_users' => true]);

        $this->get('/')
            ->assertOk()
            ->assertSee(config('app.name'))
            ->assertSee('admin.laravel@labs64.com')
            ->assertSee('demo.laravel@labs64.com')
            ->assertSee(url('/login'))
            ->assertSee(url('/register'))
            ->assertSee('Labs64 NetLicensing');
    }

    public function test_welcome_page_renders_meta_tags(): void
    {
        $this->get('/')
            ->assertSee('<title>', false)
            ->assertSee('name="robots" content="INDEX, FOLLOW"', false)
            ->assertSee('property="og:title"', false);
    }

    public function test_administrators_get_a_link_to_the_admin_area(): void
    {
        $this->actingAs($this->createAdmin())->get('/')->assertSee(url('/admin'));
        $this->actingAs($this->createUser())->get('/')->assertDontSee('href="'.url('/admin').'"', false);
    }

    public function test_locale_follows_the_browser_when_it_is_allowed(): void
    {
        config(['app.locales' => 'de']);

        $this->get('/', ['Accept-Language' => 'de-DE,de;q=0.9']);

        $this->assertSame('de', app()->getLocale());
    }

    public function test_unknown_pages_return_not_found(): void
    {
        $this->get('/does-not-exist')->assertNotFound();
    }
}
