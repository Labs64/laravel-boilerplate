<?php

namespace Tests\Feature;

use App\Models\Auth\User\User;
use App\Notifications\Auth\ConfirmEmail;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    public function test_the_account_page_is_for_signed_in_users(): void
    {
        $this->get('/account')->assertRedirect(route('login'));

        $this->actingAs($this->createUser(['name' => 'Jane Example']))
            ->get('/account')
            ->assertOk()
            ->assertSee('Jane Example');
    }

    public function test_a_user_changes_their_name(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->put('/account', ['name' => 'New Name'])
            ->assertSessionHasNoErrors();

        $this->assertSame('New Name', $user->fresh()->name);
    }

    public function test_the_address_cannot_be_changed_when_it_is_switched_off(): void
    {
        config(['auth.users.change_email' => false]);
        $user = $this->createUser();

        $this->actingAs($user)->put('/account', ['name' => $user->name, 'email' => 'elsewhere@example.com']);

        $this->assertNotSame('elsewhere@example.com', $user->fresh()->email);
    }

    public function test_a_changed_address_has_to_be_confirmed(): void
    {
        Notification::fake();
        config(['auth.users.change_email' => true]);
        $user = $this->createUser();

        $this->actingAs($user)
            ->put('/account', ['name' => $user->name, 'email' => 'elsewhere@example.com'])
            ->assertRedirect(route('login'));

        $this->assertSame('elsewhere@example.com', $user->fresh()->email);
        $this->assertFalse((bool) $user->fresh()->confirmed);
        $this->assertGuest();
        Notification::assertSentTo($user, ConfirmEmail::class);
    }

    public function test_changing_the_password_asks_for_the_current_one(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->put('/account/password', [
                'current_password' => 'not-the-password',
                'password' => 'brand-new-password',
                'password_confirmation' => 'brand-new-password',
            ])
            ->assertSessionHasErrors(['current_password']);

        $this->assertSame($user->password, $user->fresh()->password);
    }

    public function test_changing_the_password_keeps_the_current_session(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->put('/account/password', [
                'current_password' => 'secret-password',
                'password' => 'brand-new-password',
                'password_confirmation' => 'brand-new-password',
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue(password_verify('brand-new-password', $user->fresh()->password));
        $this->get('/account')->assertOk();
    }

    public function test_linking_asks_for_a_provider_that_is_configured(): void
    {
        $this->actingAs($this->createUser())->get('/account/social/github')->assertNotFound();
    }

    public function test_a_provider_is_linked_from_the_account_page(): void
    {
        config([
            'services.github.client_id' => 'id',
            'services.github.client_secret' => 'secret',
        ]);

        $user = $this->createUser();

        $this->actingAs($user)
            ->get('/account/social/github')
            ->assertRedirect(route('social.redirect', ['github']));

        $this->fakeProviderUser('social@example.com', 'github');

        $this->get('/social/login/github')->assertRedirect(route('account'));

        $this->assertDatabaseHas('social_accounts', ['user_id' => $user->id, 'provider' => 'github', 'provider_id' => '12345']);
        $this->assertSame(1, User::count());
    }

    public function test_a_provider_that_belongs_to_someone_else_is_not_linked(): void
    {
        $owner = $this->createUser();
        $owner->providers()->create(['provider' => 'github', 'provider_id' => '12345', 'token' => 'old']);

        $user = $this->createUser();

        $this->actingAs($user)->withSession(['social_link' => true]);
        $this->fakeProviderUser('social@example.com', 'github');

        $this->get('/social/login/github')
            ->assertRedirect(route('account'))
            ->assertSessionHasErrors(['social']);

        $this->assertSame(1, $owner->providers()->count());
        $this->assertSame(0, $user->fresh()->providers()->count());
    }

    public function test_a_provider_is_unlinked(): void
    {
        $user = $this->createUser();
        $user->providers()->create(['provider' => 'github', 'provider_id' => '12345', 'token' => 'old']);

        $this->actingAs($user)->delete('/account/social/github')->assertSessionHasNoErrors();

        $this->assertSame(0, $user->fresh()->providers()->count());
    }

    public function test_signed_in_devices_are_listed_with_the_database_session_driver(): void
    {
        $user = $this->createUser();
        config(['session.driver' => 'database']);
        $this->storeSession('other-device', $user->id);

        $this->actingAs($user)
            ->get('/account')
            ->assertOk()
            ->assertSee(__('views.account.sessions.header'))
            ->assertSee('10.0.0.1');
    }

    public function test_a_device_can_be_signed_out(): void
    {
        $user = $this->createUser();
        config(['session.driver' => 'database']);
        $this->storeSession('other-device', $user->id);

        $this->actingAs($user)->delete('/account/sessions/other-device')->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('sessions', ['id' => 'other-device']);
    }

    public function test_the_device_of_another_user_cannot_be_signed_out(): void
    {
        $other = $this->createUser();
        config(['session.driver' => 'database']);
        $this->storeSession('other-device', $other->id);

        $this->actingAs($this->createUser())->delete('/account/sessions/other-device');

        $this->assertDatabaseHas('sessions', ['id' => 'other-device']);
    }

    public function test_deleting_the_account_asks_for_the_password(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->delete('/account', ['password' => 'not-the-password'])
            ->assertSessionHasErrors(['password']);

        $this->assertNotSoftDeleted($user);
    }

    public function test_a_user_deletes_their_own_account(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->delete('/account', ['password' => 'secret-password'])
            ->assertRedirect('/');

        $this->assertSoftDeleted($user);
        $this->assertGuest();
    }

    public function test_the_last_administrator_cannot_delete_their_own_account(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->delete('/account', ['password' => 'secret-password'])
            ->assertSessionHasErrors(['password']);

        $this->assertNotSoftDeleted($admin);
    }

    public function test_a_changed_address_needs_no_confirmation_when_that_is_switched_off(): void
    {
        Notification::fake();
        config(['auth.users.change_email' => true, 'auth.users.confirm_email' => false]);
        $user = $this->createUser();

        $this->actingAs($user)
            ->put('/account', ['name' => $user->name, 'email' => 'elsewhere@example.com'])
            ->assertSessionHasNoErrors();

        $this->assertSame('elsewhere@example.com', $user->fresh()->email);
        $this->assertTrue((bool) $user->fresh()->confirmed);
        $this->assertAuthenticatedAs($user);
        Notification::assertNothingSent();
    }

    /**
     * @return array<string, array{0: array<string, bool>}>
     */
    public static function administratorsWhoCannotSignIn(): array
    {
        return [
            'deactivated' => [['active' => false]],
            'unconfirmed' => [['confirmed' => false]],
        ];
    }

    #[DataProvider('administratorsWhoCannotSignIn')]
    public function test_an_administrator_who_cannot_sign_in_does_not_count_as_another_one(array $state): void
    {
        $admin = $this->createAdmin();
        $this->createAdmin($state);

        $this->actingAs($admin)
            ->delete('/account', ['password' => 'secret-password'])
            ->assertSessionHasErrors(['password']);

        $this->assertNotSoftDeleted($admin);
    }

    public function test_an_administrator_deletes_their_account_when_another_remains(): void
    {
        $admin = $this->createAdmin();
        $this->createAdmin();

        $this->actingAs($admin)
            ->delete('/account', ['password' => 'secret-password'])
            ->assertRedirect('/');

        $this->assertSoftDeleted($admin);
    }

    public function test_deleting_the_account_empties_the_session(): void
    {
        $this->actingAs($this->createUser())
            ->withSession(['left-behind' => 'value'])
            ->delete('/account', ['password' => 'secret-password'])
            ->assertSessionMissing('left-behind')
            ->assertSessionHas('status', __('views.account.delete.done'));
    }

    public function test_signing_out_a_device_ends_its_remember_me_cookie(): void
    {
        $user = $this->createUser();
        $user->setRememberToken('token-of-the-other-device');
        $user->save();
        config(['session.driver' => 'database']);
        $this->storeSession('other-device', $user->id);

        $this->actingAs($user)->delete('/account/sessions/other-device');

        $this->assertNotSame('token-of-the-other-device', $user->fresh()->getRememberToken());
        $this->assertAuthenticatedAs($user);
    }

    public function test_expired_sessions_are_not_listed_as_devices(): void
    {
        $user = $this->createUser();
        config(['session.driver' => 'database']);
        $this->storeSession('old-device', $user->id, now()->subMinutes(config('session.lifetime') + 1)->timestamp);

        $this->actingAs($user)
            ->get('/account')
            ->assertOk()
            ->assertDontSee('10.0.0.1');
    }

    public function test_a_linked_provider_without_credentials_can_still_be_unlinked(): void
    {
        $user = $this->createUser();
        $user->providers()->create(['provider' => 'github', 'provider_id' => '12345', 'token' => 'old']);

        $this->actingAs($user)
            ->get('/account')
            ->assertSee(route('account.social.unlink', ['github']))
            ->assertDontSee('href="'.route('account.social.link', ['github']).'"', false);
    }

    public function test_the_only_way_into_an_account_without_an_address_cannot_be_unlinked(): void
    {
        $this->configureProviders('facebook');
        $user = $this->createUserWithoutAddress();

        $this->actingAs($user)
            ->delete('/account/social/facebook')
            ->assertSessionHasErrors(['social']);

        $this->assertSame(1, $user->providers()->count());
    }

    public function test_an_account_without_an_address_can_give_up_each_provider_but_the_last_usable_one(): void
    {
        $this->configureProviders('facebook', 'github');
        $user = $this->createUserWithoutAddress();
        $user->providers()->create(['provider' => 'github', 'provider_id' => '999', 'token' => 'old']);

        // The provider the address was made from is as replaceable as any other.
        $this->actingAs($user)->delete('/account/social/facebook')->assertSessionHasNoErrors();
        $this->actingAs($user->fresh())->delete('/account/social/github')->assertSessionHasErrors(['social']);

        $this->assertSame(['github'], $user->providers()->pluck('provider')->all());
    }

    public function test_a_provider_without_credentials_is_not_another_way_in(): void
    {
        $this->configureProviders('facebook');
        $user = $this->createUserWithoutAddress();
        $user->providers()->create(['provider' => 'github', 'provider_id' => '999', 'token' => 'old']);

        $this->actingAs($user)->delete('/account/social/facebook')->assertSessionHasErrors(['social']);

        $this->assertSame(2, $user->providers()->count());
    }

    public function test_a_new_address_replaces_the_placeholder(): void
    {
        config(['auth.users.change_email' => true]);
        Notification::fake();
        $user = $this->createUserWithoutAddress();

        $this->actingAs($user)->put('/account', ['name' => $user->name, 'email' => 'real@example.com']);

        $this->assertFalse($user->fresh()->email_is_placeholder);
    }

    public function test_an_account_without_an_address_is_asked_to_confirm_with_its_provider(): void
    {
        $this->configureProviders('facebook');

        $this->actingAs($this->createUserWithoutAddress())
            ->get('/account')
            ->assertOk()
            ->assertSee(route('account.confirm', ['facebook']))
            ->assertDontSee('id="delete_password"', false);
    }

    public function test_an_account_without_an_address_is_deleted_after_confirming_with_its_provider(): void
    {
        $this->configureProviders('facebook');
        $user = $this->createUserWithoutAddress();

        $this->actingAs($user)
            ->post('/account/confirm/facebook')
            ->assertRedirect(route('social.redirect', ['facebook']));

        $this->fakeProviderUser(null, 'facebook');
        $this->get('/social/login/facebook')->assertRedirect(route('account'));
        $this->assertNotSoftDeleted($user);

        $this->get('/account')->assertSee(route('account.destroy'))->assertDontSee('id="delete_password"', false);
        $this->delete('/account')->assertRedirect('/');

        $this->assertSoftDeleted($user);
    }

    public function test_another_identity_at_the_provider_confirms_nothing(): void
    {
        $this->configureProviders('facebook');
        $user = $this->createUserWithoutAddress('999');

        $this->actingAs($user)->post('/account/confirm/facebook');
        // The provider answers with identity 12345, which is not the linked one.
        $this->fakeProviderUser(null, 'facebook');

        $this->get('/social/login/facebook')
            ->assertRedirect(route('account'))
            ->assertSessionHasErrors(['social']);
        $this->delete('/account')->assertSessionHasErrors(['password']);

        $this->assertNotSoftDeleted($user);
        $this->assertSame(1, User::count());
    }

    public function test_a_confirmation_expires(): void
    {
        $this->configureProviders('facebook');
        $user = $this->createUserWithoutAddress();
        $this->actingAs($user)->post('/account/confirm/facebook');
        $this->fakeProviderUser(null, 'facebook');
        $this->get('/social/login/facebook');

        $this->travel(6)->minutes();
        $this->delete('/account')->assertSessionHasErrors(['password']);

        $this->assertNotSoftDeleted($user);
    }

    public function test_a_confirmation_counts_only_for_the_user_who_gave_it(): void
    {
        $user = $this->createUserWithoutAddress();

        $this->actingAs($user)
            ->withSession(['identity_confirmed' => ['user' => $user->id + 1, 'at' => now()->timestamp]])
            ->delete('/account')
            ->assertSessionHasErrors(['password']);

        $this->assertNotSoftDeleted($user);
    }

    public function test_a_user_with_an_address_confirms_with_their_password_only(): void
    {
        $this->configureProviders('facebook');
        $user = $this->createUser();
        $user->providers()->create(['provider' => 'facebook', 'provider_id' => '12345', 'token' => 'old']);

        $this->actingAs($user)->post('/account/confirm/facebook')->assertNotFound();
        $this->withSession(['identity_confirmed' => ['user' => $user->id, 'at' => now()->timestamp]])
            ->delete('/account')
            ->assertSessionHasErrors(['password']);

        $this->assertNotSoftDeleted($user);
    }

    public function test_the_last_administrator_is_checked_again_inside_the_deletion(): void
    {
        $admin = $this->createAdmin();
        $other = $this->createAdmin();

        // The other administrator's deletion finishes just before this one starts to write.
        Event::listen(TransactionBeginning::class, fn () => DB::table('users')
            ->where('id', $other->id)
            ->update(['deleted_at' => now()]));

        $this->actingAs($admin)
            ->delete('/account', ['password' => 'secret-password'])
            ->assertSessionHasErrors(['password']);

        $this->assertNotSoftDeleted($admin);
    }

    private function configureProviders(string ...$providers): void
    {
        foreach ($providers as $provider) {
            config(["services.{$provider}.client_id" => 'id', "services.{$provider}.client_secret" => 'secret']);
        }
    }

    /** An account as social sign-up makes it when the provider sends no address. */
    private function createUserWithoutAddress(string $providerId = '12345'): User
    {
        $user = $this->createUser(['email' => "{$providerId}@facebook.com"]);
        $user->forceFill(['email_is_placeholder' => true])->save();
        $user->providers()->create(['provider' => 'facebook', 'provider_id' => $providerId, 'token' => 'old']);

        return $user;
    }

    private function storeSession(string $id, int $userId, ?int $lastActivity = null): void
    {
        DB::table('sessions')->insert([
            'id' => $id,
            'user_id' => $userId,
            'ip_address' => '10.0.0.1',
            'user_agent' => 'test',
            'payload' => '',
            'last_activity' => $lastActivity ?? now()->timestamp,
        ]);
    }

    private function fakeProviderUser(?string $email, string $provider): void
    {
        $profile = (new \Laravel\Socialite\Two\User)->setRaw([]);
        $profile->id = '12345';
        $profile->name = 'Social Person';
        $profile->email = $email;
        $profile->avatar = 'https://example.com/avatar.png';
        $profile->token = 'token';

        $driver = Mockery::mock();
        $driver->shouldReceive('user')->andReturn($profile);

        config(["services.{$provider}.client_id" => 'id', "services.{$provider}.client_secret" => 'secret']);

        Socialite::shouldReceive('driver')->with($provider)->andReturn($driver);
    }

    public function test_the_account_page_sums_up_who_you_are_and_how_well_you_are_protected(): void
    {
        $user = $this->createUser(['name' => 'Jane Example', 'email' => 'jane@example.com']);

        $this->actingAs($user)->get(route('account'))
            ->assertOk()
            ->assertSee('id="account-summary"', false)
            ->assertSee('authenticated')
            ->assertSee(__('views.account.summary.level.password'))
            ->assertSee(__('views.account.two_factor.off'));

        $user->forceFill(['two_factor_secret' => encrypt('secret'), 'two_factor_confirmed_at' => now()])->save();

        $this->actingAs($user)->get(route('account'))
            ->assertSee(__('views.account.summary.level.two_factor'))
            ->assertSee(__('views.account.two_factor.on'));
    }

    public function test_the_forms_for_a_new_password_and_deletion_open_when_they_have_an_error(): void
    {
        $user = $this->createUser();
        $this->actingAs($user);

        $this->get(route('account'))
            ->assertSee('<details class="account-fold" id="password-fold" >', false)
            ->assertSee('<details class="account-fold" id="delete-fold" >', false);

        $this->from(route('account'))->put(route('account.password'), ['form' => 'password', 'current_password' => 'wrong', 'password' => 'new-password-1', 'password_confirmation' => 'new-password-1'])
            ->assertRedirect(route('account'));
        $this->get(route('account'))
            ->assertSee('<details class="account-fold" id="password-fold" open>', false)
            ->assertSee('<details class="account-fold" id="delete-fold" >', false);

        $this->from(route('account'))->delete(route('account.destroy'), ['form' => 'delete', 'password' => 'wrong'])
            ->assertRedirect(route('account'));
        $this->get(route('account'))
            ->assertSee('<details class="account-fold" id="delete-fold" open>', false);
    }

    public function test_the_protection_hint_names_what_is_still_missing(): void
    {
        $user = $this->createUser();
        $user->passkeys()->create(['name' => 'Laptop', 'credential_id' => 'id-laptop'.$user->id, 'credential' => ['id' => 'x']]);

        $this->actingAs($user)->get(route('account'))
            ->assertSee(__('views.account.summary.level.passkey'))
            ->assertSee(__('views.account.summary.hint.passkey'))
            ->assertDontSee(__('views.account.summary.hint.password'));
    }
}
