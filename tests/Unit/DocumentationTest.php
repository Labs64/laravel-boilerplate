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
        $known = array_keys(Artisan::all());

        $unknown = array_filter($commands, fn (string $command) => str_ends_with($command, ':')
            // "php artisan make:" names a family; any command in it will do.
            ? ! array_filter($known, fn (string $name) => str_starts_with($name, $command))
            : ! in_array($command, $known, true));

        $this->assertNotEmpty($commands);
        $this->assertSame([], array_values($unknown));
    }

    /**
     * Boost appends generated guidelines to both agent files and replaces only
     * that block on update. Our guide lives outside it.
     */
    public function test_the_boost_guidelines_keep_our_guide(): void
    {
        foreach (['AGENTS.md', 'CLAUDE.md'] as $file) {
            $contents = File::get(base_path($file));

            $this->assertSame(1, substr_count($contents, '<laravel-boost-guidelines>'), $file);
            $this->assertSame(1, substr_count($contents, '</laravel-boost-guidelines>'), $file);
        }

        $this->assertStringStartsWith('@AGENTS.md', File::get(base_path('CLAUDE.md')));

        [$guide] = explode('<laravel-boost-guidelines>', File::get(base_path('AGENTS.md')));

        foreach (['## Commands', '## Behaviour to preserve', '## Security rules', '## Working method', '## Testing', '## Pitfalls'] as $section) {
            $this->assertStringContainsString($section, $guide);
        }
    }

    public function test_the_named_skills_exist(): void
    {
        preg_match_all('/`(add-[a-z-]+)`/', File::get(base_path('AGENTS.md')), $matches);
        $skills = array_unique($matches[1]);

        $this->assertNotEmpty($skills);

        foreach ($skills as $skill) {
            $file = base_path(".claude/skills/{$skill}/SKILL.md");

            $this->assertFileExists($file);
            $this->assertStringStartsWith("---\nname: {$skill}\n", File::get($file));
        }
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
