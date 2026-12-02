<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

/** API tokens on the account page. */
class ApiTokensTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['api.enabled' => true]);
    }

    public function test_the_card_is_hidden_and_creation_refused_while_the_api_is_off(): void
    {
        config(['api.enabled' => false]);
        $user = $this->createUser();

        $this->actingAs($user)->get('/account')->assertOk()->assertDontSee('account-api-tokens');
        $this->withSession(['auth.password_confirmed_at' => time()])
            ->post('/account/api-tokens', ['name' => 'script'])->assertNotFound();
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_the_card_offers_only_permissions_the_user_has(): void
    {
        $this->actingAs($this->createUserWithPermissions(['admin.access', 'users.manage']))->get('/account')
            ->assertOk()
            ->assertSee('value="users.manage"', false)
            ->assertDontSee('value="roles.manage"', false);
    }

    public function test_creating_a_token_asks_for_the_password_first(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)->post('/account/api-tokens', ['name' => 'script'])->assertRedirect(route('password.confirm'));
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_a_token_is_created_shown_once_and_logged(): void
    {
        $user = $this->createUserWithPermissions(['admin.access', 'users.manage']);

        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()])
            ->post('/account/api-tokens', ['name' => 'script', 'abilities' => ['admin.access', 'users.manage']])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('api_token');

        $token = $user->tokens()->sole();
        $this->assertSame(['admin.access', 'users.manage'], $token->abilities);
        $this->assertDatabaseHas('activity_log', ['description' => 'security.token_created', 'subject_id' => $user->id]);

        $plain = session('api_token');
        $this->get('/account')->assertSee($plain);
        $this->get('/account')->assertDontSee($plain);
    }

    public function test_nobody_gives_a_token_a_permission_they_lack(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()])
            ->post('/account/api-tokens', ['name' => 'script', 'abilities' => ['admin.access', 'users.manage']])
            ->assertSessionHasErrorsIn('apiToken', ['abilities.0', 'abilities.1']);

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_nobody_deletes_the_token_of_another_user(): void
    {
        $owner = $this->createUser();
        $token = $owner->createToken('script')->accessToken;

        $this->actingAs($this->createUser())->withSession(['auth.password_confirmed_at' => time()])
            ->delete("/account/api-tokens/{$token->id}")->assertNotFound();

        $this->assertSame(1, $owner->tokens()->count());
    }

    public function test_users_delete_their_own_tokens(): void
    {
        $owner = $this->createUser();
        $token = $owner->createToken('script')->accessToken;

        $this->actingAs($owner)->withSession(['auth.password_confirmed_at' => time()])
            ->delete("/account/api-tokens/{$token->id}")->assertRedirect(route('account').'#account-api-tokens');
        $this->assertSame(0, $owner->tokens()->count());
    }
}
