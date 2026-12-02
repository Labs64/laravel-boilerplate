<?php

namespace Tests\Feature;

use App\Models\Auth\User\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class LegalPagesTest extends TestCase
{
    use RefreshDatabase;

    private array $form = [
        'name' => 'New Person',
        'email' => 'new@example.com',
        'password' => 'secret-password',
        'password_confirmation' => 'secret-password',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    public function test_the_pages_are_off_by_default(): void
    {
        $this->get('/terms')->assertNotFound();
        $this->get('/privacy')->assertNotFound();

        $this->get('/login')->assertOk()->assertDontSee(route('legal.terms'));
        $this->get('/register')->assertOk()->assertDontSee('name="terms"', false);
    }

    public function test_switched_on_the_pages_render_their_markdown_and_are_linked(): void
    {
        config(['legal.pages' => true]);

        $this->get('/terms')->assertOk()->assertSee('<h1>Terms of service</h1>', false);
        $this->get('/privacy')->assertOk()->assertSee('<h1>Privacy policy</h1>', false);

        foreach (['/', '/login'] as $page) {
            $this->get($page)->assertSee(route('legal.terms'))->assertSee(route('legal.privacy'));
        }
    }

    public function test_html_in_the_markdown_is_shown_as_text(): void
    {
        config(['legal.pages' => true]);
        $path = resource_path('markdown/legal/terms.md');
        $original = file_get_contents($path);
        file_put_contents($path, "# Terms\n\n<script>alert(1)</script>\n\n[link](javascript:alert(1))");

        try {
            $this->get('/terms')->assertOk()
                ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
                ->assertDontSee('<script>alert(1)', false)
                ->assertDontSee('href="javascript:', false);
        } finally {
            file_put_contents($path, $original);
        }
    }

    public function test_without_acceptance_registration_stores_no_time(): void
    {
        config(['legal.pages' => true]);

        $this->get('/register')->assertDontSee('name="terms"', false);
        $this->post('/register', $this->form)->assertSessionHasNoErrors();

        $this->assertNull(User::whereEmail('new@example.com')->firstOrFail()->terms_accepted_at);
    }

    public function test_with_acceptance_registration_needs_the_box_and_stores_the_time(): void
    {
        config(['legal.pages' => true, 'legal.accept_at_registration' => true]);

        $this->get('/register')->assertSee('name="terms"', false);

        $this->post('/register', $this->form)->assertSessionHasErrors(['terms' => __('validation.custom.terms.accepted')]);
        $this->assertNull(User::whereEmail('new@example.com')->first());

        $this->freezeSecond();
        $this->post('/register', $this->form + ['terms' => '1'])->assertSessionHasNoErrors();

        $this->assertEquals(now(), User::whereEmail('new@example.com')->firstOrFail()->terms_accepted_at);
    }

    public function test_acceptance_is_not_asked_without_the_pages_to_read(): void
    {
        config(['legal.accept_at_registration' => true]);

        $this->get('/register')->assertDontSee('name="terms"', false);
        $this->post('/register', $this->form)->assertSessionHasNoErrors();
    }
}
