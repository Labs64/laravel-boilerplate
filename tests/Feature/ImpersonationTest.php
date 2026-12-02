<?php

namespace Tests\Feature;

use App\Models\Auth\User\User;
use App\Models\Protection\ProtectionShopToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class ImpersonationTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->createAdmin(['name' => 'Ada Admin', 'email' => 'ada@example.com']);
        // A real sign-in, so that the session holds who is signed in.
        $this->post('/login', ['email' => 'ada@example.com', 'password' => 'secret-password']);
        $this->nextRequest();
    }

    /** The next request reads the signed-in user from the session again, as on a real server. */
    private function nextRequest(): void
    {
        auth()->forgetGuards();
    }

    private function start(User $target)
    {
        $response = $this->post(route('admin.users.impersonate', $target));
        $this->nextRequest();

        return $response;
    }

    public function test_an_administrator_signs_in_as_a_user_and_sees_a_banner(): void
    {
        $user = $this->createUser(['name' => 'Jane Example']);

        $this->start($user)->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
        $this->get(route('home'))->assertOk()
            ->assertSee(__('views.impersonation.banner', ['name' => 'Jane Example']))
            ->assertSee(route('impersonation.stop'), false);
        $this->assertNull($user->fresh()->last_login);
    }

    public function test_the_administrator_returns_to_their_own_account(): void
    {
        $this->start($this->createUser());

        $this->post(route('impersonation.stop'))->assertRedirect(route('admin.users'));
        $this->nextRequest();

        $this->assertAuthenticatedAs($this->admin);
        $this->get('/admin')->assertOk()->assertDontSee(route('impersonation.stop'), false);
    }

    public function test_starting_and_stopping_are_in_the_audit_trail_with_the_administrator_as_the_actor(): void
    {
        $user = $this->createUser(['email' => 'jane@example.com']);

        $this->start($user);
        $this->post(route('impersonation.stop'));

        $entries = Activity::where('log_name', 'security')->orderBy('id')->get();
        $this->assertSame(['security.impersonation_started', 'security.impersonation_stopped'], $entries->pluck('description')->all());
        $this->assertTrue($entries->every(fn ($entry) => $entry->causer->is($this->admin)));
        $this->assertSame('jane@example.com', $entries[0]->properties['subject_label']);
    }

    public function test_only_administrators_do_this(): void
    {
        auth()->logout();
        $delegate = $this->createUserWithPermissions(['admin.access', 'users.manage']);
        $user = $this->createUser();
        $this->actingAs($delegate);

        $this->post(route('admin.users.impersonate', $user))->assertForbidden();

        $this->assertAuthenticatedAs($delegate);
    }

    public function test_guests_cannot(): void
    {
        auth()->logout();

        $this->post(route('admin.users.impersonate', $this->createUser()))->assertRedirect(route('login'));
    }

    public function test_never_into_another_administrator_or_oneself(): void
    {
        $other = $this->createAdmin();

        $this->start($other)->assertForbidden();
        $this->start($this->admin)->assertForbidden();

        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_a_user_who_may_not_sign_in_is_refused_like_at_the_sign_in_page(): void
    {
        $inactive = $this->createUser(['active' => false]);
        $unconfirmed = $this->createUser(['confirmed' => false]);

        $this->from('/admin/users')->start($inactive)
            ->assertRedirect('/admin/users')
            ->assertSessionHas('flash_danger');
        $this->start($unconfirmed)->assertSessionHas('flash_danger');

        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_one_cannot_sign_in_as_somebody_else_while_signed_in_as_a_user(): void
    {
        $this->start($this->createUser());

        $this->post(route('admin.users.impersonate', $this->createUser()))->assertForbidden();
    }

    public function test_the_session_is_read_only_while_signed_in_as_a_user(): void
    {
        $user = $this->createUser(['name' => 'Jane Example']);
        $this->start($user);

        $this->get('/account')->assertOk();
        $this->put('/account', ['name' => 'Hijacked'])->assertForbidden();
        $this->put('/account/password', ['current_password' => 'secret-password', 'password' => 'a-new-password-1', 'password_confirmation' => 'a-new-password-1'])->assertForbidden();
        $this->delete('/account', ['password' => 'secret-password'])->assertForbidden();

        $this->assertSame('Jane Example', $user->fresh()->name);
        $this->assertNull($user->fresh()->deleted_at);
    }

    public function test_signing_out_ends_both_sessions(): void
    {
        $this->start($this->createUser());

        $this->post('/logout')->assertRedirect('/');
        $this->nextRequest();

        $this->assertGuest();
        $this->assertNull(session('impersonator_id'));
    }

    public function test_an_administrator_who_may_no_longer_sign_in_is_not_given_back_their_account(): void
    {
        $this->start($this->createUser());
        $this->admin->update(['active' => false]);

        $this->post(route('impersonation.stop'))->assertRedirect(route('login'));
        $this->nextRequest();

        $this->assertGuest();
    }

    public function test_the_users_list_offers_it_to_administrators_for_users_only(): void
    {
        $user = $this->createUser();
        $other = $this->createAdmin();

        $this->get('/admin/users')->assertOk()
            ->assertSee(route('admin.users.impersonate', $user), false)
            ->assertDontSee(route('admin.users.impersonate', $other), false);
    }

    public function test_a_provider_cannot_be_linked_while_signed_in_as_a_user(): void
    {
        // The link would let the administrator sign in as the user later, without anybody seeing it.
        config(['services.github.client_id' => 'id', 'services.github.client_secret' => 'secret']);
        $this->start($this->createUser());

        $this->get(route('account.social.link', 'github'))->assertForbidden();
        $this->assertNull(session('social_link'));
    }

    public function test_the_membership_page_creates_no_shop_token_while_signed_in_as_a_user(): void
    {
        // A shop token is a record at NetLicensing made in the user's name.
        $this->useFakeLicensing();
        config(['protection.fake.shop_url' => 'https://shop.example.com/token']);
        $user = $this->createUser();
        $this->cacheValidation($user, false);
        $this->start($user);

        $this->get(route('protection.membership'))
            ->assertOk()
            ->assertDontSee('https://shop.example.com/token')
            ->assertSee(__('views.membership.shop.impersonating'));

        $this->assertSame(0, ProtectionShopToken::count());
    }
}
