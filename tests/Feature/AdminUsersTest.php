<?php

namespace Tests\Feature;

use App\Models\Auth\Role\Role;
use App\Models\Auth\User\User;
use App\Notifications\Auth\InviteUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class AdminUsersTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->createAdmin(['name' => 'Admin', 'email' => 'm@example.com']);
        $this->actingAs($this->admin);
    }

    public function test_an_administrator_creates_and_invites_a_user(): void
    {
        Notification::fake();

        $this->post('/admin/users', ['name' => 'New Person', 'email' => 'new@example.com'])
            ->assertRedirect(route('admin.users'));

        $user = User::whereEmail('new@example.com')->firstOrFail();
        $this->assertTrue((bool) $user->confirmed);
        $this->assertTrue($user->hasRole(config('auth.users.default_role')));
        Notification::assertSentTo($user, InviteUser::class);
    }

    public function test_an_invitation_can_be_sent_again(): void
    {
        Notification::fake();
        $user = $this->createUser();

        $this->post(route('admin.users.invite', $user))
            ->assertRedirect(route('admin.users.show', $user))
            ->assertSessionHas('flash_success');

        Notification::assertSentTo($user, InviteUser::class);
    }

    public function test_the_invitation_link_is_shown_when_the_mail_is_only_written_to_a_log(): void
    {
        Notification::fake();
        config(['mail.default' => 'log']);
        $user = $this->createUser();

        $this->post(route('admin.users.invite', $user))
            ->assertRedirect(route('admin.users.show', $user))
            ->assertSessionHas('invite_link');

        $this->get(route('admin.users.show', $user))
            ->assertOk()
            ->assertSee(__('views.admin.users.invite.dev_link'));
    }

    public function test_an_invitation_that_array_mailer_delivers_is_still_sent(): void
    {
        Notification::fake();
        config(['mail.default' => 'array']);
        $user = $this->createUser();

        $this->post(route('admin.users.invite', $user))->assertSessionHas('invite_link');

        Notification::assertSentTo($user, InviteUser::class);
    }

    public function test_an_invited_user_chooses_their_own_password(): void
    {
        Notification::fake();
        $this->post('/admin/users', ['name' => 'New Person', 'email' => 'new@example.com']);
        $user = User::whereEmail('new@example.com')->firstOrFail();

        // The link exactly as the invitation mail carries it.
        $link = Notification::sent($user, InviteUser::class)->sole()->toMail($user)->actionUrl;
        $token = basename(parse_url($link, PHP_URL_PATH));
        auth()->logout();

        $this->get($link)->assertOk();
        $this->post('/password/reset', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'chosen-by-the-user',
            'password_confirmation' => 'chosen-by-the-user',
        ])->assertRedirect('/');

        $this->assertTrue(Hash::check('chosen-by-the-user', $user->fresh()->password));
    }

    public function test_the_invitation_says_when_its_link_expires_and_how_to_get_another(): void
    {
        config(['auth.passwords.users.expire' => 45]);
        $user = $this->createUser();

        $mail = (string) (new InviteUser)->toMail($user)->render();

        $this->assertStringContainsString('45 minutes', $mail);
        $this->assertStringContainsString(route('password.request'), $mail);
    }

    public function test_the_page_that_adds_a_user_shows_where_it_belongs(): void
    {
        $this->get('/admin/users/create')
            ->assertOk()
            ->assertSee('aria-label="Breadcrumb"', false)
            ->assertSee('href="'.route('account').'"', false);
    }

    public function test_an_address_that_already_has_an_account_is_not_invited_again(): void
    {
        Notification::fake();
        $this->createUser(['email' => 'taken@example.com']);

        $this->post('/admin/users', ['name' => 'Someone', 'email' => 'taken@example.com'])
            ->assertSessionHasErrors(['email']);

        Notification::assertNothingSent();
    }

    private function form(User $user, array $overrides = []): array
    {
        return array_merge([
            'name' => $user->name,
            'email' => $user->email,
            'active' => '1',
            'confirmed' => '1',
        ], $overrides);
    }

    public function test_users_are_listed_sorted_by_email_and_can_be_resorted(): void
    {
        $this->createUser(['name' => 'Zed', 'email' => 'a@example.com']);
        $this->createUser(['name' => 'Bob', 'email' => 'z@example.com']);

        $this->get('/admin/users')->assertSeeInOrder(['a@example.com', 'm@example.com', 'z@example.com']);
        $this->get('/admin/users?sort=name&direction=desc')->assertSeeInOrder(['a@example.com', 'z@example.com', 'm@example.com']);
    }

    public function test_users_are_paginated(): void
    {
        foreach (range(1, 16) as $i) {
            $this->createUser(['email' => sprintf('user%02d@example.com', $i)]);
        }

        $this->get('/admin/users')->assertSee('page=2')->assertDontSee('user16@example.com');
        $this->get('/admin/users?page=2')->assertSee('user16@example.com');
    }

    public function test_user_details_render(): void
    {
        $user = $this->createUser(['name' => 'Detail Person']);
        $user->last_login = now();
        $user->save();

        $this->get("/admin/users/{$user->id}")->assertOk()->assertSee('Detail Person')->assertSee($user->email);
    }

    public function test_details_render_for_a_user_who_never_logged_in(): void
    {
        $user = $this->createUser();

        $this->get("/admin/users/{$user->id}")->assertOk()->assertSee($user->email);
    }

    public function test_edit_form_renders_with_roles(): void
    {
        $user = $this->createUser(['name' => 'Edit Person']);

        $this->get("/admin/users/{$user->id}/edit")
            ->assertOk()
            ->assertSee('value="Edit Person"', false)
            ->assertSee('name="roles[]"', false)
            ->assertSee('name="_method"', false)
            ->assertSee('administrator');
    }

    public function test_user_can_be_updated_with_roles_and_password(): void
    {
        $user = $this->createUser();
        $role = Role::firstOrCreate(['name' => 'editor']);

        $this->put("/admin/users/{$user->id}", $this->form($user, [
            'name' => 'Renamed',
            'password' => 'another-password',
            'password_confirmation' => 'another-password',
            'roles' => [$role->id],
        ]))->assertSessionHasNoErrors()->assertRedirect(route('admin.users'));

        $user->refresh()->load('roles');
        $this->assertSame('Renamed', $user->name);
        $this->assertTrue(Hash::check('another-password', $user->password));
        $this->assertSame(['editor'], $user->roles->pluck('name')->all());
    }

    public function test_leaving_the_password_empty_keeps_the_old_password(): void
    {
        $user = $this->createUser();

        $this->put("/admin/users/{$user->id}", $this->form($user, ['password' => '', 'password_confirmation' => '']))
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('secret-password', $user->fresh()->password));
    }

    public function test_unchecking_flags_deactivates_the_user(): void
    {
        $user = $this->createUser();

        $this->put("/admin/users/{$user->id}", ['name' => $user->name, 'email' => $user->email]);

        $this->assertFalse((bool) $user->fresh()->active);
        $this->assertFalse((bool) $user->fresh()->confirmed);
    }

    public function test_removing_every_role_in_the_form_removes_them(): void
    {
        $user = $this->createUser();

        $this->put("/admin/users/{$user->id}", $this->form($user, ['roles' => ['']]));

        $this->assertCount(0, $user->fresh()->roles);
    }

    public function test_saving_an_administrator_does_not_deactivate_them(): void
    {
        $this->put("/admin/users/{$this->admin->id}", ['name' => 'Admin Renamed', 'email' => $this->admin->email]);

        $this->assertTrue((bool) $this->admin->fresh()->active);
        $this->assertTrue((bool) $this->admin->fresh()->confirmed);
    }

    public function test_a_new_password_needs_eight_characters(): void
    {
        $user = $this->createUser();

        $this->put("/admin/users/{$user->id}", $this->form($user, ['password' => 'seven77', 'password_confirmation' => 'seven77']))
            ->assertSessionHasErrors('password');
    }

    public function test_users_can_be_searched_by_name_or_email(): void
    {
        $this->createUser(['name' => 'Findable Fran', 'email' => 'fran@example.com']);
        $this->createUser(['name' => 'Other Olly', 'email' => 'olly@example.com']);

        $this->get('/admin/users?q=findable')->assertSee('fran@example.com')->assertDontSee('olly@example.com');
        $this->get('/admin/users?q=olly@')->assertSee('olly@example.com')->assertDontSee('fran@example.com');
        $this->get('/admin/users?q=%25')->assertDontSee('olly@example.com')->assertSee(__('views.admin.users.index.empty_search'));
    }

    public function test_deleted_users_can_be_searched(): void
    {
        $this->createUser(['email' => 'gone-a@example.com'])->delete();
        $this->createUser(['email' => 'gone-b@example.com'])->delete();

        $this->get('/admin/users?deleted=1&q=gone-a')->assertSee('gone-a@example.com')->assertDontSee('gone-b@example.com');
    }

    public function test_email_must_stay_unique(): void
    {
        $user = $this->createUser();

        $this->put("/admin/users/{$user->id}", $this->form($user, ['email' => 'm@example.com']))
            ->assertSessionHasErrors('email');
    }

    public function test_user_can_be_deleted_listed_for_restore_and_restored(): void
    {
        $user = $this->createUser(['email' => 'gone@example.com']);

        $this->delete("/admin/users/{$user->id}/destroy")->assertRedirect(route('admin.users'))->assertSessionHas('flash_success');
        $this->assertSoftDeleted('users', ['id' => $user->id]);
        $this->get('/admin/users')->assertDontSee('gone@example.com');
        $this->get('/admin/users?deleted=1')->assertSee('gone@example.com')->assertSee(route('admin.users.restore-user', $user->id), false);

        $this->get("/admin/users/{$user->id}/restore")->assertStatus(405);
        $this->post("/admin/users/{$user->id}/restore")->assertRedirect(route('admin.users'))->assertSessionHas('flash_success');
        $this->assertNotNull(User::find($user->id));
    }

    public function test_a_plain_link_cannot_delete_a_user(): void
    {
        $user = $this->createUser();

        $this->get("/admin/users/{$user->id}/destroy")->assertStatus(405);

        $this->assertNotNull(User::find($user->id));
    }

    public function test_administrators_cannot_delete_themselves(): void
    {
        $this->delete("/admin/users/{$this->admin->id}/destroy")
            ->assertRedirect(route('admin.users'))
            ->assertSessionHas('flash_danger');

        $this->assertNotNull(User::find($this->admin->id));
    }

    public function test_deleting_or_restoring_an_unknown_user_says_so(): void
    {
        $this->delete('/admin/users/999/destroy')
            ->assertRedirect(route('admin.users'))
            ->assertSessionHas('flash_danger', __('exceptions.backend.access.users.delete_error'));

        $this->post('/admin/users/999/restore')
            ->assertRedirect(route('admin.users'))
            ->assertSessionHas('flash_danger', __('exceptions.backend.access.users.restore_error'));
    }

    public function test_membership_page_shows_cached_license_state(): void
    {
        $this->cacheValidation($this->createUser(['email' => 'licensed@example.com']), true);

        $this->get('/admin/membership')
            ->assertOk()
            ->assertSee('licensed@example.com')
            ->assertSee('MODULE-1')
            ->assertSee(__('views.membership.valid'));
    }

    public function test_membership_page_sums_up_who_has_a_valid_plan(): void
    {
        $this->cacheValidation($this->createUser(['email' => 'paid@example.com']), true, now()->addMonth()->toIso8601String());
        $this->cacheValidation($this->createUser(['email' => 'lapsed@example.com']), false);
        $this->createUser(['email' => 'never@example.com']);

        $this->get('/admin/membership')
            ->assertOk()
            ->assertSee('id="membership-summary"', false)
            ->assertSeeInOrder([
                __('views.membership.admin.summary.valid'), '1',
                __('views.membership.admin.summary.invalid'), '1',
                __('views.membership.admin.summary.unchecked'), '1',
            ])
            ->assertSee(__('views.membership.admin.check_again'))
            ->assertSee(__('views.membership.admin.never_checked'));
    }

    public function test_the_user_page_sums_up_the_account_with_its_actions_at_the_top(): void
    {
        $user = $this->createUser(['name' => 'Nora Newcomer', 'email' => 'nora@example.com', 'confirmed' => false]);

        $this->get(route('admin.users.show', $user))
            ->assertOk()
            ->assertSee('id="user-summary"', false)
            ->assertSee('mailto:nora@example.com', false)
            ->assertSee(__('views.admin.users.show.not_confirmed'))
            ->assertSee(route('admin.users.edit', $user), false)
            ->assertSee(route('admin.users.impersonate', $user), false)
            ->assertSee(__('views.admin.users.show.joined'));
    }
}
