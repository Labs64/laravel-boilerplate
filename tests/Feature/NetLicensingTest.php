<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Mockery;
use NetLicensing\Context;
use NetLicensing\NetLicensingCurl;
use NetLicensing\NetLicensingService;
use NetLicensing\RestException;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionProperty;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

/**
 * Runs the real NetLicensing client with only its HTTP transport replaced.
 */
class NetLicensingTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    private $curl;

    private $originalCurl;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalCurl = $this->curlProperty()->getValue(NetLicensingService::getInstance());
        $this->curl = Mockery::mock(NetLicensingCurl::class)->makePartial();
        $this->curl->shouldReceive('setHeader', 'removeHeader', 'setTimeout');
        $this->curlProperty()->setValue(NetLicensingService::getInstance(), $this->curl);
    }

    protected function tearDown(): void
    {
        $this->curlProperty()->setValue(NetLicensingService::getInstance(), $this->originalCurl);
        parent::tearDown();
    }

    private function curlProperty(): ReflectionProperty
    {
        return new ReflectionProperty(NetLicensingService::class, 'curl');
    }

    private function respond(int $status, ?object $body): void
    {
        $this->curl->shouldReceive('get', 'post')->andReturnUsing(function () use ($status, $body) {
            $this->curl->httpStatusCode = $status;

            return $body;
        });
    }

    private function item(array $properties): object
    {
        return (object) [
            'property' => array_map(fn ($name, $value) => (object) compact('name', 'value'), array_keys($properties), $properties),
            'list' => [],
        ];
    }

    private function answer(bool $valid): object
    {
        return (object) [
            'ttl' => now()->addHour()->toIso8601String(),
            'items' => (object) ['item' => [$this->item([
                'productModuleNumber' => 'MODULE-1',
                'valid' => $valid ? 'true' : 'false',
            ])]],
        ];
    }

    public function test_an_administrator_repeats_a_check_that_is_still_cached(): void
    {
        $user = $this->createUser();
        $this->cacheValidation($user, true);
        $this->respond(200, $this->answer(false));

        $this->actingAs($this->createAdmin())
            ->from('/admin/membership')
            ->post("/admin/membership/{$user->id}/repeat")
            ->assertRedirect('/admin/membership');

        $this->assertFalse($user->fresh()->protectionValidation->isValid('MODULE-1'));
        $this->assertDatabaseCount('protection_validations', 1);
    }

    public function test_a_failed_repeated_check_is_reported_and_keeps_the_stored_answer(): void
    {
        Exceptions::fake();
        $user = $this->createUser();
        $this->cacheValidation($user, false);
        $this->respond(500, null);

        $this->actingAs($this->createAdmin())
            ->from('/admin/membership')
            ->post("/admin/membership/{$user->id}/repeat")
            ->assertRedirect('/admin/membership')
            ->assertSessionHas('flash_danger', __('views.membership.repeat_failed', ['email' => $user->email]));

        Exceptions::assertReported(RestException::class);
        $this->assertFalse($user->fresh()->protectionValidation->isValid('MODULE-1'));
        $this->postJson("/admin/membership/{$user->id}/repeat")->assertStatus(502);
    }

    public function test_a_plain_link_cannot_repeat_a_check(): void
    {
        $user = $this->createUser();

        $this->actingAs($this->createAdmin())->get("/admin/membership/{$user->id}/repeat")->assertStatus(405);
    }

    public function test_validation_result_is_converted_and_cached(): void
    {
        $user = $this->createUser();
        $this->respond(200, (object) [
            'ttl' => now()->addHour()->toIso8601String(),
            'items' => (object) ['item' => [$this->item([
                'productModuleNumber' => 'MODULE-1',
                'valid' => 'true',
                'expires' => '2030-01-01T00:00:00Z',
            ])]],
        ]);

        $this->assertTrue($user->hasAccess('MODULE-1'));
        $this->assertDatabaseCount('protection_validations', 1);

        $user = $user->fresh();
        $this->assertFalse($user->protectionValidation->isExpired());
        $this->assertSame('2030-01-01T00:00:00Z', $user->protectionValidation->getValidationResult('MODULE-1')['expires']);
        $this->assertFalse($user->hasAccess('OTHER-MODULE'));
    }

    public function test_feature_answers_are_converted_like_the_module(): void
    {
        $user = $this->createUser();
        $module = $this->item(['productModuleNumber' => 'PT-1', 'valid' => 'true', 'pricingPlanName' => 'Pro']);
        $module->list = [
            (object) ['name' => 'REPORTS', 'property' => [(object) ['name' => 'valid', 'value' => 'true'], (object) ['name' => 'type', 'value' => 'FEATURE']]],
            (object) ['name' => 'EXPORT', 'property' => [(object) ['name' => 'valid', 'value' => 'false'], (object) ['name' => 'type', 'value' => 'FEATURE']]],
        ];
        $this->respond(200, (object) ['ttl' => now()->addHour()->toIso8601String(), 'items' => (object) ['item' => [$module]]]);

        $validation = app('netlicensing')->validate($user);

        $this->assertTrue($validation->hasFeature('PT-1', 'REPORTS'));
        $this->assertFalse($validation->hasFeature('PT-1', 'EXPORT'));
        $this->assertFalse($user->fresh()->protectionValidation->getValidationResult('PT-1')['EXPORT'][0]['valid']);
    }

    public function test_an_invalid_license_gives_no_access(): void
    {
        $user = $this->createUser();
        $this->respond(200, (object) [
            'ttl' => now()->addHour()->toIso8601String(),
            'items' => (object) ['item' => [$this->item(['productModuleNumber' => 'MODULE-1', 'valid' => 'false'])]],
        ]);

        $this->assertFalse($user->hasAccess('MODULE-1'));
    }

    public function test_rejected_credentials_are_reported_with_a_hint(): void
    {
        $this->respond(401, (object) []);
        $this->curl->shouldReceive('toArray')->andReturn(['httpStatusCode' => 401]);

        $this->withoutExceptionHandling();
        $this->expectException(RestException::class);
        $this->expectExceptionMessage('NetLicensing-Setup#12-troubleshooting');

        $this->actingAs($this->createUser())->get(route('member.example'));
    }

    public function test_access_is_blocked_when_netlicensing_returns_an_error(): void
    {
        $this->respond(500, (object) []);
        $this->curl->shouldReceive('toArray')->andReturn(['httpStatusCode' => 500]);

        $this->actingAs($this->createUser())->get(route('member.example'))->assertInternalServerError();
    }

    public function test_access_is_blocked_when_netlicensing_cannot_be_reached(): void
    {
        $this->curl->shouldReceive('post')->andThrow(new \ErrorException('Could not resolve host'));

        $this->actingAs($this->createUser())->get(route('member.example'))->assertInternalServerError();
    }

    public function test_the_connection_always_uses_the_api_key(): void
    {
        config(['protection.connection.api_key' => 'the-key']);

        $context = app('netlicensing')->context();

        $this->assertSame(Context::APIKEY_IDENTIFICATION, $context->getSecurityMode());
        $this->assertSame('the-key', $context->getApiKey());
    }

    /** Answers token requests like NetLicensing does, and records what was sent. */
    private function acceptTokens(array &$sent): void
    {
        $this->curl->shouldReceive('post')->andReturnUsing(function ($url, $data) use (&$sent) {
            $this->curl->httpStatusCode = 200;
            $sent[] = $data;

            return (object) ['items' => (object) ['item' => [$this->item(array_merge($data, [
                'number' => 'TOKEN-'.count($sent),
                'expirationTime' => now()->addDay()->toIso8601String(),
                'shopURL' => 'https://shop.example.com/'.count($sent),
            ]))]]];
        });
    }

    public static function localAddresses(): array
    {
        return [
            'localhost' => ['http://localhost', 'http://localtest.me'],
            'a port, a path and a query' => ['http://localhost:8080/membership/clear-cache?dest=x', 'http://localtest.me:8080/membership/clear-cache?dest=x'],
            'a subdomain of localhost' => ['http://app.localhost/x', 'http://localtest.me/x'],
            '127.0.0.1' => ['http://127.0.0.1/membership', 'http://localtest.me/membership'],
            '::1' => ['https://[::1]/membership', 'https://localtest.me/membership'],
        ];
    }

    #[DataProvider('localAddresses')]
    public function test_local_return_addresses_go_through_a_name_netlicensing_accepts(string $local, string $sentAs): void
    {
        // NetLicensing answers "403" to localhost and IP addresses, but accepts a name that points to this machine.
        config(['protection.defaults.shop.local_return_host' => 'localtest.me']);
        $sent = [];
        $this->acceptTokens($sent);
        $user = $this->createUser();

        $token = protection_shop_token($user, $local, $local);
        $again = protection_shop_token($user, $local, $local);

        $this->assertSame($sentAs, $sent[0]['successURL']);
        $this->assertSame($sentAs, $sent[0]['cancelURL']);
        $this->assertSame($token->shop_url, $again->shop_url);
        $this->assertCount(1, $sent);
    }

    public function test_another_ip_address_is_left_out(): void
    {
        // NetLicensing refuses it, and a name for this machine would lead elsewhere.
        $sent = [];
        $this->acceptTokens($sent);

        protection_shop_token($this->createUser(), 'http://192.168.1.10/membership', 'http://192.168.1.10/');

        $this->assertArrayNotHasKey('successURL', $sent[0]);
        $this->assertArrayNotHasKey('cancelURL', $sent[0]);
    }

    public function test_public_return_addresses_are_sent_unchanged(): void
    {
        $sent = [];
        $this->acceptTokens($sent);

        protection_shop_token($this->createUser(), 'https://app.example.com/membership', 'https://app.example.com/');

        $this->assertSame('https://app.example.com/membership', $sent[0]['successURL']);
        $this->assertSame('https://app.example.com/', $sent[0]['cancelURL']);
    }

    public function test_the_membership_page_works_when_the_shop_link_is_refused(): void
    {
        Exceptions::fake();
        $user = $this->createUser();
        $this->cacheValidation($user, false);
        $this->respond(403, (object) []);

        $this->actingAs($user)->get(route('protection.membership.failed'))
            ->assertOk()
            ->assertSee(__('views.membership.state.inactive'))
            ->assertSee(__('views.membership.page.shop_unavailable'));

        Exceptions::assertReported(RestException::class);
    }

    public function test_a_shop_token_is_created_reused_and_replaced(): void
    {
        $user = $this->createUser();
        $number = 0;
        $this->curl->shouldReceive('post')->andReturnUsing(function ($url, $data) use (&$number) {
            $this->curl->httpStatusCode = 200;
            $number++;

            return (object) ['items' => (object) ['item' => [$this->item(array_merge($data, [
                'number' => "TOKEN-{$number}",
                'expirationTime' => now()->addDay()->toIso8601String(),
                'shopURL' => "https://shop.example.com/{$number}",
                'successURLTitle' => $data['successURLTitle'],
            ]))]]];
        });

        $first = protection_shop_token($user, 'https://app.test/a', 'https://app.test/cancel');
        $again = protection_shop_token($user, 'https://app.test/a', 'https://app.test/cancel');
        $other = protection_shop_token($user, 'https://app.test/b', 'https://app.test/cancel');

        $this->assertSame('https://shop.example.com/1', $first->shop_url);
        $this->assertSame($first->shop_url, $again->shop_url);
        $this->assertSame('https://shop.example.com/2', $other->shop_url);
        $this->assertDatabaseCount('protection_shop_tokens', 1);
    }
}
