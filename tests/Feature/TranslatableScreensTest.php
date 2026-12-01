<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Lang;
use Tests\Concerns\CreatesUsers;
use Tests\TestCase;

/**
 * In a locale that has no translations at all, every text is marked by the
 * handler for missing keys. What is left unmarked was never passed to __().
 */
class TranslatableScreensTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    private function pseudoLocale(): void
    {
        config(['app.locale' => 'xx', 'app.fallback_locale' => 'xx']);
        app()->setLocale('xx');
        app()->setFallbackLocale('xx');

        Lang::handleMissingKeysUsing(fn (string $key) => "⟦{$key}⟧");
    }

    protected function tearDown(): void
    {
        Lang::handleMissingKeysUsing(null);
        parent::tearDown();
    }

    /** @return array<string, mixed> */
    private function shellOf(string $html): array
    {
        preg_match('#<script type="application/json" id="admin-shell">(.*?)</script>#s', $html, $found);

        return json_decode($found[1], true);
    }

    /** Every text of the page that is not inside a script or a style. */
    private function visibleTexts(string $html): array
    {
        $html = preg_replace('#<(script|style)\b.*?</\1>#s', '', $html);
        $texts = preg_split('/\s*<[^>]*>\s*/', $html);

        return array_values(array_filter(array_map(fn ($text) => trim(html_entity_decode($text)), $texts), fn ($text) => $text !== ''));
    }

    public function test_the_labels_for_scripts_come_from_the_language_files(): void
    {
        $this->pseudoLocale();

        $html = $this->actingAs($this->createAdmin())->get('/admin/roles')->assertOk()->getContent();
        $labels = $this->shellOf($html)['labels'];

        $this->assertArrayHasKey('tables', $labels);

        array_walk_recursive($labels, function ($text, $key) {
            $this->assertStringStartsWith('⟦', $text, "The label \"{$key}\" is not translated");
        });
    }

    public function test_a_crud_screen_has_no_text_outside_the_language_files(): void
    {
        $this->pseudoLocale();

        $html = $this->actingAs($this->createAdmin())->get('/admin/roles')->assertOk()->getContent();

        $unmarked = array_filter(
            $this->visibleTexts($html),
            // Data (role names, the user's name, the year), names of products and symbols are not interface texts.
            fn (string $text) => ! str_contains($text, '⟦')
                && ! preg_match('/^(administrator|authenticated|Jane Example|NetLicensing|GuideChimp|Labs64\.IO Ecosystem|[\d\p{P}\p{S}K]+|.|©.*)$/u', $text)
                && ! str_contains($text, config('app.name')),
        );

        $this->assertSame([], array_values($unmarked));
    }

    public function test_a_second_locale_changes_the_table_texts(): void
    {
        config(['app.locale' => 'de']);
        app()->setLocale('de');
        app('translator')->addLines(['views.table.info' => 'Zeige _START_–_END_ von _TOTAL_'], 'de');
        app()->setFallbackLocale('en');

        $html = $this->actingAs($this->createAdmin())->get('/admin/roles')->assertOk()->getContent();

        $this->assertSame('Zeige _START_–_END_ von _TOTAL_', $this->shellOf($html)['labels']['tables']['info']);
    }
}
