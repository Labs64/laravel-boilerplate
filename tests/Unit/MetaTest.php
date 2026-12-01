<?php

namespace Tests\Unit;

use App\Helpers\Meta\Meta;
use Tests\TestCase;

class MetaTest extends TestCase
{
    public function test_renders_title_tags_and_properties(): void
    {
        config(['meta.title_suffix' => '| Site']);
        $meta = new Meta;
        $meta->title('Page');
        $meta->tag('description', 'About');
        $meta->property('og:type', 'website');

        $html = (string) $meta->render();

        $this->assertStringContainsString('<title>Page | Site</title>', $html);
        $this->assertStringContainsString('<meta name="description" content="About">', $html);
        $this->assertStringContainsString('<meta property="og:type" content="website">', $html);
    }

    public function test_renders_only_requested_keys(): void
    {
        $meta = new Meta;
        $meta->tag('description', 'About');
        $meta->tag('author', 'Someone');

        $html = (string) $meta->render(['author']);

        $this->assertStringContainsString('author', $html);
        $this->assertStringNotContainsString('description', $html);
    }

    public function test_escapes_values(): void
    {
        $meta = new Meta;
        $meta->title('</title><script>');
        $meta->tag('description', '"><script>');

        $this->assertStringNotContainsString('<script>', (string) $meta->render());
    }
}
