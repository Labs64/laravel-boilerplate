<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passkeys\Passkey;
use Laravel\Passkeys\Passkeys;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class PasskeyTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    private function passkeyOf($user, string $name = 'Laptop'): Passkey
    {
        return $user->passkeys()->create(['name' => $name, 'credential_id' => 'id-'.$name.$user->id, 'credential' => ['id' => 'x']]);
    }

    public function test_a_passkey_signs_in_a_user_who_may_sign_in(): void
    {
        $passkey = $this->passkeyOf($this->createUser());

        $this->assertTrue(Passkeys::allowsLogin(request(), $passkey));
    }

    public function test_a_passkey_does_not_sign_in_a_deactivated_user(): void
    {
        $passkey = $this->passkeyOf($this->createUser(['active' => false]));

        $this->assertFalse(Passkeys::allowsLogin(request(), $passkey));
    }

    public function test_a_passkey_does_not_sign_in_an_unconfirmed_user(): void
    {
        $passkey = $this->passkeyOf($this->createUser(['confirmed' => false]));

        $this->assertFalse(Passkeys::allowsLogin(request(), $passkey));
    }

    public function test_the_sign_in_options_are_offered_to_visitors_only(): void
    {
        $this->getJson('/passkeys/login/options')->assertOk()->assertJsonStructure(['options' => ['challenge']]);

        $this->actingAs($this->createUser())->getJson('/passkeys/login/options')->assertRedirect();
    }

    public function test_managing_passkeys_needs_a_signed_in_user_who_confirmed_the_password(): void
    {
        $this->getJson('/user/passkeys/options')->assertUnauthorized();

        $this->actingAs($this->createUser())->getJson('/user/passkeys/options')->assertStatus(423);

        $this->withSession(['auth.password_confirmed_at' => time()])
            ->getJson('/user/passkeys/options')
            ->assertOk()
            ->assertJsonStructure(['options' => ['challenge']]);
    }

    public function test_a_user_deletes_their_own_passkey_and_nobody_else_s(): void
    {
        $user = $this->createUser();
        $other = $this->createUser();
        $own = $this->passkeyOf($user);
        $foreign = $this->passkeyOf($other);

        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);

        $this->delete(route('passkey.destroy', $foreign))->assertForbidden();
        $this->delete(route('passkey.destroy', $own))->assertRedirect();

        $this->assertDatabaseMissing('passkeys', ['id' => $own->id]);
        $this->assertDatabaseHas('passkeys', ['id' => $foreign->id]);
    }

    public function test_confirming_the_password_for_passkeys_leads_back_to_the_account_page(): void
    {
        $this->get(route('account.confirm-password'))->assertRedirect(route('login'));

        $this->actingAs($this->createUser())
            ->get(route('account.confirm-password'))
            ->assertRedirect(route('password.confirm'));

        $this->post(route('password.confirm.store'), ['password' => 'secret-password'])
            ->assertRedirect(route('account'));
    }

    public function test_the_sign_in_page_offers_a_passkey(): void
    {
        $this->get('/login')->assertOk()->assertSee('data-passkey-login', false);
    }
}
