<?php

namespace Tests\Feature;

use App\Models\Auth\User\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

/** A token can do only what its user and its abilities allow. */
class ApiTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['api.enabled' => true]);
    }

    /** A request with this token; the guard forgets the user of the one before, as a new request would. */
    private function api(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token);
    }

    /** @param  list<string>  $abilities */
    private function tokenFor(User $user, array $abilities = []): string
    {
        return $user->createToken('test', $abilities)->plainTextToken;
    }

    public function test_the_api_is_off_by_default(): void
    {
        config(['api.enabled' => false]);
        $token = $this->tokenFor($this->createAdmin(), ['admin.access', 'users.manage']);

        $this->api($token)->get('/api/v1/user')->assertNotFound();
    }

    public function test_requests_without_a_valid_token_get_401_in_json(): void
    {
        $this->get('/api/v1/user')->assertUnauthorized()->assertJson(['message' => 'Unauthenticated.']);
        $this->api('1|not-a-token')->get('/api/v1/user')->assertUnauthorized();
    }

    public function test_the_session_of_the_web_pages_does_not_open_the_api(): void
    {
        $this->actingAs($this->createAdmin())->getJson('/api/v1/user')->assertUnauthorized();
    }

    public function test_every_token_reads_its_own_user_without_secrets(): void
    {
        $user = $this->createUser(['name' => 'Jane']);

        $this->api($this->tokenFor($user))->getJson('/api/v1/user')
            ->assertOk()
            ->assertJsonPath('data.name', 'Jane')
            ->assertJsonPath('data.roles', ['authenticated'])
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.remember_token');
    }

    public function test_a_token_needs_the_ability_and_its_user_the_permission(): void
    {
        $manager = $this->createUserWithPermissions(['admin.access', 'users.manage']);

        // The user may, the token may not.
        $this->api($this->tokenFor($manager, ['admin.access']))->getJson('/api/v1/users')->assertForbidden();

        // Both may.
        $this->api($this->tokenFor($manager, ['admin.access', 'users.manage']))->getJson('/api/v1/users')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        // The token may, the user may not: abilities never add to the user's permissions.
        $plain = $this->createUser();
        $this->api($this->tokenFor($plain, ['admin.access', 'users.manage', 'roles.manage']))->getJson('/api/v1/users')->assertForbidden();
        $this->api($this->tokenFor($plain, ['admin.access', 'users.manage', 'roles.manage']))->getJson('/api/v1/roles')->assertForbidden();
    }

    public function test_a_permission_taken_from_the_user_stops_the_token(): void
    {
        $manager = $this->createUserWithPermissions(['admin.access', 'users.manage']);
        $token = $this->tokenFor($manager, ['admin.access', 'users.manage']);
        $this->api($token)->getJson('/api/v1/users')->assertOk();

        $role = $manager->roles()->where('name', '!=', 'authenticated')->firstOrFail();
        $role->forceFill(['permissions' => ['admin.access']])->save();
        $this->api($token)->getJson('/api/v1/users')->assertForbidden();
    }

    public function test_a_user_who_may_not_sign_in_loses_the_api(): void
    {
        $user = $this->createUser();
        $token = $this->tokenFor($user);

        $user->update(['active' => false]);

        $this->api($token)->getJson('/api/v1/user')->assertUnauthorized();
    }

    public function test_admin_abilities_follow_the_two_factor_requirement(): void
    {
        config(['auth.two_factor.require_for_administrators' => true]);
        $admin = $this->createAdmin();
        $token = $this->tokenFor($admin, ['admin.access', 'roles.manage']);

        $this->api($token)->getJson('/api/v1/roles')->assertForbidden();
        // Reading one's own profile is not part of the admin area.
        $this->api($token)->getJson('/api/v1/user')->assertOk();

        $this->enableTwoFactor($admin);
        $this->api($token)->getJson('/api/v1/roles')->assertOk()->assertJsonFragment(['name' => 'administrator']);
    }

    public function test_an_unlicensed_user_gets_403_in_json(): void
    {
        $this->useFakeLicensing('expired');
        // config/api.php's product_module adds this middleware when the routes are loaded.
        Route::middleware(['api', 'auth:sanctum', 'protection:MTEST,protection.membership'])
            ->get('api/v1/licensed-test', fn () => ['ok' => true]);

        $this->api($this->tokenFor($this->createUser()))->get('/api/v1/licensed-test')
            ->assertForbidden()
            ->assertJson(['message' => __('views.api.unlicensed')]);
    }
}
