<?php

namespace Tests;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tests do not need a front-end build.
        $this->withoutVite();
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
