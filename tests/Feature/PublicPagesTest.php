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

        $this->get('/')->assertOk();
        $this->get('/login')->assertOk()->assertDontSee('admin.laravel@local.local');
    }

    public function test_the_landing_page_offers_the_sample_accounts_when_switched_on(): void
    {
        config(['app.show_sample_users' => true]);

        $this->get('/')
            ->assertOk()
            ->assertSee(__('views.welcome.feature.areas.title'))
            ->assertSee('href="'.e(route('login', ['sample' => 'demo.laravel@local.local'])).'"', false);
        $this->get('/login')
            ->assertOk()
            ->assertSee('admin.laravel@local.local')
            ->assertSee('data-sample-password="demo"', false);

        $this->actingAs($this->createUser())->get('/')->assertRedirect(route('home'));
    }

    public function test_setup_does_not_create_sample_accounts_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('app:setup')->assertSuccessful();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_welcome_page_shows_the_application_name_and_guest_links(): void
    {
        config(['app.show_sample_users' => false]);

        $this->get('/')
            ->assertOk()
            ->assertSee(config('app.name'))
            ->assertSee(url('/login'))
            ->assertSee(url('/register'));
    }

    public function test_supporters_are_credited_in_the_footers(): void
    {
        foreach ([$this->get('/'), $this->actingAs($this->createAdmin())->get('/admin')] as $response) {
            $response->assertOk()->assertSeeInOrder([
                '<footer',
                'Supported by',
                'https://labs64.io', 'Labs64.IO Ecosystem',
                'https://l64.cc/nlaff/VXZPYHCTC', 'NetLicensing',
                'https://www.labs64.com/guidechimp/', 'GuideChimp',
                '</footer>',
            ], false);
        }
    }

    public function test_the_admin_navigation_has_no_advertising_links(): void
    {
        $content = $this->actingAs($this->createAdmin())->get('/admin')->getContent();

        preg_match('#<aside class="sidebar".*?</aside>#s', $content, $sidebar);
        preg_match('#id="admin-shell">(.*?)</script>#s', $content, $palette);

        // Neither the sidebar nor the command palette, which is built from the same menu.
        foreach ([$sidebar[0], str_replace('\/', '/', $palette[1])] as $navigation) {
            $this->assertStringNotContainsString('l64.cc', $navigation);
            $this->assertStringNotContainsString('labs64.com', $navigation);
        }
    }

    public function test_welcome_page_renders_meta_tags(): void
    {
        $this->get('/')
            ->assertSee('<title>', false)
            ->assertSee('name="robots" content="INDEX, FOLLOW"', false)
            ->assertSee('property="og:title"', false);
    }

    public function test_the_landing_page_names_the_application_once_and_describes_it(): void
    {
        $name = config('app.name');

        $this->get('/')
            ->assertSee('<title>'.e($name).'</title>', false)
            ->assertSee('name="description" content="'.e(__('views.welcome.tagline')).'"', false)
            ->assertSee('property="og:image" content="'.asset('images/dashboard.png').'"', false);

        $this->get('/login')->assertSee('<title>'.e(__('views.auth.login.header').' | '.$name).'</title>', false);
    }

    public function test_only_users_who_may_enter_the_admin_area_get_a_link_to_it(): void
    {
        $this->actingAs($this->createAdmin())->get(route('home'))->assertSee('href="'.route('admin.dashboard').'"', false);
        $this->actingAs($this->createUser())->get(route('home'))->assertDontSee('href="'.route('admin.dashboard').'"', false);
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

    public function test_the_sign_in_pages_say_what_to_do_beside_what_the_application_offers(): void
    {
        foreach (['login' => 'login', 'register' => 'register', 'password.request' => 'passwords.email'] as $route => $page) {
            $this->get(route($route))
                ->assertOk()
                ->assertSee('class="auth-aside"', false)
                ->assertSee(__('views.auth.aside.title', ['app' => config('app.name')]))
                ->assertSee(__("views.auth.{$page}.subtitle"));
        }
    }
}
