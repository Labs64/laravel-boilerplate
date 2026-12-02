<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class HelpersTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    public function test_protection_directive_checks_the_license(): void
    {
        $user = $this->createUser();
        $this->cacheValidation($user, true);
        $this->actingAs($user);
        $template = "@protection('MODULE-1') member @else visitor @endprotection";

        $this->assertSame('member', trim(Blade::render($template)));
        $this->assertSame('visitor', trim(Blade::render(str_replace('MODULE-1', 'MODULE-2', $template))));
    }

    public function test_reported_exceptions_are_mailed_when_recipients_are_configured(): void
    {
        config(['app.debug_emails' => 'dev@example.com, ops@example.com']);

        report(new RuntimeException('Something broke'));

        $message = Mail::mailer()->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertCount(2, $message->getTo());
        $this->assertStringContainsString('Error RuntimeException', $message->getSubject());
    }

    public function test_the_meta_alias_works_in_templates(): void
    {
        $html = Blade::render("@php(Meta::tag('author', 'Alias Author')) @meta(['author'])");

        $this->assertStringContainsString('content="Alias Author"', $html);
    }

    public function test_health_check_responds(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_is_admin_answers_for_guests_too(): void
    {
        $this->assertFalse(isAdmin());
    }
}
