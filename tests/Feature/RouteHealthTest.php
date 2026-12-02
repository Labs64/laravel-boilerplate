<?php

namespace Tests\Feature;

use App\Models\Auth\Role\Role;
use App\Models\Auth\User\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class RouteHealthTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    /**
     * Routes a page test cannot request: they send mail, change state, call
     * NetLicensing or a social provider, or need a token or file on disk.
     */
    private const SKIP = [
        'confirm/resend/{email}',
        'confirm/{user_by_code}',
        'member/example',
        'membership',
        'membership/access-denied',
        'membership/clear-cache',
        'social/login/{provider}',
        'social/redirect/{provider}',
    ];

    public function test_every_get_page_answers_without_a_server_error(): void
    {
        $user = $this->createUser();
        $admin = $this->createAdmin();
        $role = Role::firstOrCreate(['name' => 'authenticated']);

        $pages = collect(Route::getRoutes())
            ->filter(fn ($route) => in_array('GET', $route->methods(), true))
            ->map(fn ($route) => $route->uri())
            ->unique()
            ->reject(fn (string $uri) => in_array($uri, self::SKIP, true))
            ->reject(fn (string $uri) => str_starts_with($uri, '_debugbar') || str_starts_with($uri, 'storage/'))
            ->map(fn (string $uri) => $this->address($uri, $user, $role))
            ->values();

        foreach (['guest' => null, 'user' => $user, 'administrator' => $admin] as $actor => $signedIn) {
            $signedIn ? $this->actingAs($signedIn) : auth()->logout();

            foreach ($pages as $page) {
                $response = $this->get($page);

                $this->assertLessThan(500, $response->getStatusCode(), "{$page} fails for the {$actor}");

                $closed = ['guest' => '#^/(admin|account)(/|$)#', 'user' => '#^/admin(/|$)#'][$actor] ?? null;

                if ($closed && preg_match($closed, $page)) {
                    $this->assertFalse($response->isSuccessful(), "{$page} is open to the {$actor}");
                }
            }
        }
    }

    private function address(string $uri, User $user, Role $role): string
    {
        $address = '/'.str_replace(
            ['{user}', '{role}', '{record}', '{id}', '{token}', '{email}', '{user_by_code}', '{provider}', '{path}', '{view?}', '{fileIdentifier}', '{folderIdentifier}'],
            [$user->id, $role->id, $role->id, $user->id, 'token', $user->email, $user->confirmation_code, 'github', 'test.txt', '', 'test', 'test'],
            $uri,
        );

        // A placeholder left in place answers 404, which would hide a broken page.
        $this->assertStringNotContainsString('{', $address, "Add a value for {$uri} to RouteHealthTest::address()");

        return $address;
    }
}
