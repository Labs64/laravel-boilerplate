<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;
use Tests\TestCase;

class TranslationsTest extends TestCase
{
    public function test_every_literal_translation_key_in_the_application_has_a_text(): void
    {
        $files = collect([app_path(), resource_path('views'), base_path('routes')])
            ->flatMap(fn (string $directory) => File::allFiles($directory));

        $keys = $files->flatMap(function ($file) {
            preg_match_all('/__\(\s*([\'"])((?:views|auth|notification|exceptions|validation)\.[^\'"{$]+)\1/', $file->getContents(), $matches);

            return $matches[2];
        })->unique()->reject(fn (string $key) => str_ends_with($key, '.'));

        $this->assertGreaterThan(50, $keys->count());
        $this->assertSame([], $keys->reject(fn (string $key) => Lang::has($key))->values()->all());
    }
}
