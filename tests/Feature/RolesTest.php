<?php

namespace Tests\Feature;

use App\Models\Auth\Role\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class RolesTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    public function test_role_screens_are_only_for_administrators(): void
    {
        foreach (['/admin/roles', '/admin/roles/data', '/admin/roles/create', '/admin/roles/export'] as $page) {
            auth()->logout();
            $this->get($page)->assertRedirect(route('login'));
            $this->actingAs($this->createUser())->get($page)->assertForbidden();
        }

        $this->post('/admin/roles', ['name' => 'intruder'])->assertForbidden();
        $this->assertDatabaseMissing('roles', ['name' => 'intruder']);
    }

    public function test_form_errors_are_not_listed_twice(): void
    {
        $role = Role::firstOrCreate(['name' => 'editor']);
        $this->actingAs($this->createAdmin())->from("/admin/roles/{$role->id}/edit");

        $page = $this->followingRedirects()->put("/admin/roles/{$role->id}", ['name' => '']);

        // Once next to the field; the shell does not repeat it above the form.
        $this->assertSame(1, substr_count($page->getContent(), 'field is required'));
    }

    public function test_the_list_renders_in_the_admin_shell(): void
    {
        $this->actingAs($this->createAdmin())->get('/admin/roles')
            ->assertOk()
            ->assertSee('data-shell="admin"', false)
            ->assertSee('data-ajax="'.route('admin.roles.data').'"', false)
            ->assertSee('class="breadcrumb"', false);
    }

    public function test_rows_are_searched_on_the_server_with_user_counts(): void
    {
        $admin = $this->createAdmin();
        Role::create(['name' => 'editor']);

        $response = $this->actingAs($admin)->getJson('/admin/roles/data?search[value]=admin')->assertOk();

        $response->assertJsonPath('recordsTotal', 3)->assertJsonPath('recordsFiltered', 1);
        $this->assertStringContainsString('administrator', $response->json('data.0.0'));
        $this->assertSame('1', trim(strip_tags($response->json('data.0.1'))));
    }

    public function test_search_treats_wildcards_literally_and_export_follows_the_search(): void
    {
        $this->actingAs($this->createAdmin());
        Role::create(['name' => '100% editor']);

        $this->getJson('/admin/roles/data?search[value]=%25')->assertOk()->assertJsonPath('recordsFiltered', 1);

        $csv = $this->get('/admin/roles/export?search=editor')->assertOk()->streamedContent();
        $this->assertStringContainsString('100% editor', $csv);
        $this->assertStringNotContainsString('administrator', $csv);
    }

    public function test_a_role_can_be_created_renamed_and_deleted(): void
    {
        $this->actingAs($this->createAdmin());

        $this->post('/admin/roles', ['name' => 'editor'])->assertRedirect(route('admin.roles.index'));
        $role = Role::where('name', 'editor')->firstOrFail();

        $this->put("/admin/roles/{$role->id}", ['name' => 'author'])->assertSessionHasNoErrors();
        $this->assertSame('author', $role->fresh()->name);

        $this->delete("/admin/roles/{$role->id}")->assertRedirect(route('admin.roles.index'));
        $this->assertNull(Role::find($role->id));
    }

    public function test_role_names_are_unique(): void
    {
        $this->actingAs($this->createAdmin())
            ->post('/admin/roles', ['name' => 'administrator'])
            ->assertSessionHasErrors('name');
    }

    public function test_roles_the_application_depends_on_cannot_be_renamed_or_deleted(): void
    {
        $this->actingAs($this->createAdmin());

        foreach (['administrator', 'authenticated'] as $name) {
            $role = Role::where('name', $name)->firstOrFail();

            $this->put("/admin/roles/{$role->id}", ['name' => 'renamed'])
                ->assertSessionHasErrors(['name' => __('views.admin.roles.protected_rename')]);
            $this->delete("/admin/roles/{$role->id}")->assertSessionHas('flash_danger');
            $this->assertSame($name, $role->fresh()?->name);
        }
    }

    public function test_the_export_contains_the_roles(): void
    {
        $csv = $this->actingAs($this->createAdmin())->get('/admin/roles/export')->assertOk()->streamedContent();

        $this->assertStringContainsString('administrator', $csv);
    }
}
