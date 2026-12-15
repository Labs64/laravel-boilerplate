<?php

namespace Tests;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Mockery;
use NetLicensing\NetLicensingCurl;
use NetLicensing\NetLicensingService;
use ReflectionProperty;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tests do not need a front-end build.
        $this->withoutVite();

        $this->refuseNetLicensingRequests();
    }

    /**
     * Tests never call NetLicensing. A page that asks it without a fake (useFakeLicensing(),
     * cacheValidation() or the transport of NetLicensingTest) gets an error instead, which
     * the licence checks treat as a refusal.
     */
    private function refuseNetLicensingRequests(): void
    {
        $curl = Mockery::mock(NetLicensingCurl::class)->makePartial();
        $curl->shouldReceive('setHeader', 'removeHeader', 'setTimeout', 'setUserAgent');
        $curl->shouldReceive('get', 'post', 'put', 'delete')
            ->andThrow(new RuntimeException('Tests never call NetLicensing: use a fake.'));

        (new ReflectionProperty(NetLicensingService::class, 'curl'))->setValue(NetLicensingService::getInstance(), $curl);
    }

    /**
     * AuthenticateSession compares the password hash kept in the session with
     * the signed-in user. Switching users in one test would otherwise sign the
     * new user straight out, so this starts from a clean slate like a new login.
     */
    public function actingAs(Authenticatable $user, $guard = null): static
    {
        $this->app['auth']->forgetGuards();
        $this->app['session']->forget('password_hash_'.$this->app['auth']->getDefaultDriver());

        return parent::actingAs($user, $guard);
    }
}
