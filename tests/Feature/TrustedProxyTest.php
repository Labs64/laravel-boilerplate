<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrustedProxyTest extends TestCase
{
    use RefreshDatabase;

    /** A request that a TLS-terminating proxy at 10.0.0.5 forwards for the client at $client. */
    private function forwarded(string $client): static
    {
        return $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.5'])
            ->withHeaders(['X-Forwarded-Proto' => 'https', 'X-Forwarded-For' => $client]);
    }

    public function test_the_setting_is_documented_and_trusts_nobody_by_default(): void
    {
        $this->assertArrayHasKey('proxies', config('trustedproxy', []));
        $this->assertNull(config('trustedproxy.proxies'));
        $this->assertStringContainsString('TRUSTED_PROXIES=', file_get_contents(base_path('.env.example')));
    }

    public function test_forwarded_headers_are_ignored_when_no_proxy_is_trusted(): void
    {
        $this->forwarded('203.0.113.7')->get('/login')
            ->assertOk()
            ->assertSee('http://localhost/login', false)
            ->assertDontSee('https://localhost/login', false);
    }

    public function test_a_trusted_proxy_gives_the_scheme_the_visitor_used(): void
    {
        config(['trustedproxy.proxies' => '10.0.0.0/8']);

        $this->forwarded('203.0.113.7')->get('/login')
            ->assertOk()
            ->assertSee('https://localhost/login', false);
    }

    public function test_a_proxy_that_is_not_trusted_is_ignored_even_when_others_are(): void
    {
        config(['trustedproxy.proxies' => '192.0.2.1']);

        $this->forwarded('203.0.113.7')->get('/login')
            ->assertSee('http://localhost/login', false);
    }

    public function test_rate_limits_count_visitors_behind_a_trusted_proxy_separately(): void
    {
        config(['trustedproxy.proxies' => '10.0.0.0/8']);

        for ($i = 0; $i < 5; $i++) {
            $this->forwarded('203.0.113.7')->post('/register')->assertRedirect();
        }

        $this->forwarded('203.0.113.7')->post('/register')->assertStatus(429);
        $this->forwarded('203.0.113.8')->post('/register')->assertRedirect();
    }

    public function test_rate_limits_see_only_the_proxy_when_it_is_not_trusted(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->forwarded('203.0.113.7')->post('/register')->assertRedirect();
        }

        // Without trust, a visitor cannot pick a fresh address by sending a header.
        $this->forwarded('203.0.113.8')->post('/register')->assertStatus(429);
    }
}
