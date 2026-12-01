<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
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
}
