<?php

namespace Tests\Unit;

use App\Helpers\ToJs\ToJs;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class ToJsTest extends TestCase
{
    public function test_stores_reads_and_forgets_values(): void
    {
        $js = new ToJs;
        $js->put(['a' => 1, 'b' => fn () => 'lazy']);

        $this->assertSame(['a' => 1, 'b' => 'lazy'], $js->get());
        $js->forget('a');
        $this->assertSame('fallback', $js->get('a', 'fallback'));
    }

    public function test_blade_directive_cannot_break_out_of_the_script_tag(): void
    {
        app('tojs')->put(['name' => '</script><script>alert(1)</script>']);

        $html = Blade::render('@tojs');

        $this->assertSame(1, substr_count($html, '</script>'));
    }
}
