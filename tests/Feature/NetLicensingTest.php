<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use NetLicensing\NetLicensingCurl;
use NetLicensing\NetLicensingService;
use NetLicensing\RestException;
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
        $this->curl->shouldReceive('setHeader', 'removeHeader');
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
        $this->curl->shouldReceive('post')->andReturnUsing(function () use ($status, $body) {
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
        $this->expectExceptionMessage('NetLicensing-Connection-Error');

        $this->actingAs($this->createUser())->get(route('protection.membership'));
    }

    public function test_access_is_blocked_when_netlicensing_returns_an_error(): void
    {
        $this->respond(500, (object) []);
        $this->curl->shouldReceive('toArray')->andReturn(['httpStatusCode' => 500]);

        $this->actingAs($this->createUser())->get(route('protection.membership'))->assertInternalServerError();
    }

    public function test_access_is_blocked_when_netlicensing_cannot_be_reached(): void
    {
        $this->curl->shouldReceive('post')->andThrow(new \ErrorException('Could not resolve host'));

        $this->actingAs($this->createUser())->get(route('protection.membership'))->assertInternalServerError();
    }

    public function test_access_is_blocked_when_the_security_mode_is_unknown(): void
    {
        config(['protection.connection.security_mode' => 'APIKYE']);
        $this->curl->shouldReceive('toArray')->andReturn(['httpStatusCode' => 0]);

        $this->actingAs($this->createUser())->get(route('protection.membership'))->assertInternalServerError();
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
