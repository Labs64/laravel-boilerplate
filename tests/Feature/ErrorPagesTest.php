<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use CreatesUsers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.debug' => false]);
    }

    public function test_not_found_uses_the_theme_and_hides_internal_messages(): void
    {
        Route::get('/_missing', fn () => abort(404, 'No query results for model [App\\Secret]'));

        $this->get('/_missing')->assertNotFound()->assertSee('error-page', false)->assertDontSee('App\\Secret');
    }

    public function test_forbidden_shows_the_reason_given_by_the_application(): void
    {
        Route::get('/_forbidden', fn () => abort(403, 'Only owners may do that.'));

        $this->get('/_forbidden')->assertForbidden()->assertSee('Only owners may do that.');
    }

    public function test_a_signed_in_user_is_refused_inside_the_application_with_the_permission_named(): void
    {
        $this->actingAs($this->createUser())->get('/admin/users')
            ->assertForbidden()
            ->assertSee('id="content"', false)
            ->assertSee(__('views.errors.403.needs', ['permission' => __('permissions.users.manage')]))
            ->assertSee('href="'.route('home').'"', false)
            ->assertDontSee('This action is unauthorized.');
    }

    public function test_a_guest_refusal_keeps_the_plain_error_page(): void
    {
        Route::get('/_forbidden_guest', fn () => abort(403));

        $this->get('/_forbidden_guest')->assertForbidden()->assertSee('error-page', false);
    }

    public function test_server_errors_never_show_the_exception(): void
    {
        Route::get('/_broken', fn () => throw new RuntimeException('SQLSTATE secret detail'));

        $this->get('/_broken')->assertStatus(500)->assertSee('error-page', false)->assertDontSee('SQLSTATE');
    }

    public function test_every_common_status_has_a_page(): void
    {
        foreach ([403, 404, 419, 429, 500, 503] as $status) {
            Route::get("/_status/{$status}", fn () => abort($status));

            $this->get("/_status/{$status}")->assertStatus($status)->assertSee('error-page', false);
        }
    }

    public function test_an_error_page_names_the_application_and_offers_a_retry_where_it_helps(): void
    {
        Route::get('/_expired', fn () => abort(419));

        $this->get('/_expired')
            ->assertSee('class="error-brand"', false)
            ->assertSee(config('app.name'))
            ->assertSee(__('views.errors.retry'))
            ->assertSee('Labs64.IO');

        $this->get('/_missing')->assertDontSee(__('views.errors.retry'));
    }
}
