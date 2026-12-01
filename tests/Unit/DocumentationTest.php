<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** Fails when the README or the agent guide names something that does not exist. */
class DocumentationTest extends TestCase
{
    private function documents(): string
    {
        return File::get(base_path('README.md'))."\n".File::get(base_path('AGENTS.md'));
    }

    private function named(string $pattern): array
    {
        preg_match_all($pattern, $this->documents(), $matches);

        return array_values(array_unique($matches[1]));
    }

    public function test_artisan_commands_exist(): void
    {
        $commands = $this->named('/php artisan ([a-z][a-z0-9:-]+)/');

        $this->assertNotEmpty($commands);
        $this->assertSame([], array_values(array_diff($commands, array_keys(Artisan::all()))));
    }

    public function test_composer_and_npm_scripts_exist(): void
    {
        $composer = array_keys(json_decode(File::get(base_path('composer.json')), true)['scripts']);
        $npm = array_keys(json_decode(File::get(base_path('package.json')), true)['scripts']);

        $this->assertSame([], array_values(array_diff($this->named('/`composer ([a-z][a-z:-]+)`/'), [...$composer, 'audit', 'install', 'require', 'update'])));
        $this->assertSame([], array_values(array_diff($this->named('/`npm run ([a-z:-]+)`/'), $npm)));
    }

    public function test_files_named_in_the_agent_guide_exist(): void
    {
        preg_match_all('#`((?:app|bootstrap|config|database|dockerfiles|lang|resources|routes|scripts|tests)(?:/[\w./-]+)?|[\w.-]+\.(?:php|yml|js|json|xml)|Makefile|\.env\.example)`#', File::get(base_path('AGENTS.md')), $matches);
        $paths = array_unique($matches[1]);

        $this->assertGreaterThan(20, count($paths));
        $this->assertSame([], array_values(array_filter($paths, fn (string $path) => ! File::exists(base_path($path)))));
    }

    public function test_make_targets_exist(): void
    {
        preg_match_all('/^([a-z-]+):/m', File::get(base_path('Makefile')), $targets);

        $this->assertSame([], array_values(array_diff($this->named('/`make ([a-z-]+)`/'), $targets[1])));
    }
}
