<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class AvatarTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    public function test_the_gravatar_address_comes_from_the_normalised_email(): void
    {
        $user = $this->createUser(['email' => 'Jane.Example@Example.com']);
        $hash = hash('sha256', 'jane.example@example.com');

        $this->assertSame("https://secure.gravatar.com/avatar/{$hash}.jpg?s=80&d=mm&r=g", $user->getGravatar());
        $this->assertSame("https://secure.gravatar.com/avatar/{$hash}.jpg?s=200&d=mm&r=g", $user->getGravatar(200));
    }

    public function test_the_gravatar_address_follows_the_settings(): void
    {
        config(['gravatar.default' => [
            'size' => 40,
            'fallback' => 'identicon',
            'secure' => false,
            'maximumRating' => 'pg',
            'forceDefault' => true,
            'forceExtension' => null,
        ]]);
        $user = $this->createUser(['email' => 'jane@example.com']);
        $hash = hash('sha256', 'jane@example.com');

        $this->assertSame(
            "https://www.gravatar.com/avatar/{$hash}?s=40&d=identicon&r=pg&forcedefault=y",
            $user->getGravatar(),
        );
    }
}
