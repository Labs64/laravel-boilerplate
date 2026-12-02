<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Generates an admin CRUD screen with everything it needs, following the
 * steps of .claude/skills/add-crud-screen. The files it writes come from
 * app/Console/Commands/stubs/feature; the files it changes are edited next
 * to the roles screen, which it uses as the anchor.
 */
class MakeFeature extends Command
{
    protected $signature = 'app:make-feature {name : The model, in singular, such as Product or BlogPost}';

    protected $description = 'Generate an admin CRUD screen: model, migration, factory, controller, route, menu entry, permission, texts and tests';

    public function handle(): int
    {
        $model = Str::studly(Str::singular((string) $this->argument('name')));

        if (! preg_match('/^[A-Z][A-Za-z0-9]*$/', $model)) {
            $this->components->error('Give the name of a model, such as Product or BlogPost.');

            return self::FAILURE;
        }

        $replacements = $this->replacements($model);

        $files = [
            "app/Models/{$model}.php" => 'model',
            "database/factories/{$model}Factory.php" => 'factory',
            "app/Http/Controllers/Admin/{$model}Controller.php" => 'controller',
            "tests/Feature/{$model}ScreenTest.php" => 'test',
        ];

        $existing = array_filter(array_keys($files), fn (string $path) => File::exists(base_path($path)));

        if ($existing !== [] || $this->permissionExists($replacements['{{ permission }}'])) {
            $this->components->error("{$model} exists already: ".implode(', ', $existing ?: ['config/permissions.php']).'.');

            return self::FAILURE;
        }

        try {
            $edits = [
                'config/permissions.php' => $this->addPermission(...),
                'routes/web.php' => $this->addRoute(...),
                'config/menu.php' => $this->addMenuItem(...),
                'routes/breadcrumbs.php' => $this->addBreadcrumbs(...),
                'lang/en.json' => $this->addTexts(...),
            ];

            // Prepare every change first, so that a missing anchor writes nothing.
            $changed = [];
            foreach ($edits as $path => $edit) {
                $changed[$path] = $edit(File::get(base_path($path)), $replacements);
            }
        } catch (RuntimeException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $files['database/migrations/'.date('Y_m_d_His')."_create_{$replacements['{{ table }}']}_table.php"] = 'migration';

        foreach ($files as $path => $stub) {
            File::ensureDirectoryExists(dirname(base_path($path)));
            File::put(base_path($path), $this->render($stub, $replacements));
            $this->components->task($path);
        }

        foreach ($changed as $path => $contents) {
            File::put(base_path($path), $contents);
            $this->components->task($path);
        }

        $this->newLine();
        $this->components->info("Run the migration, then open /{$replacements['{{ uri }}']}. Add your columns to the migration, the model, the factory and the controller.");

        return self::SUCCESS;
    }

    /** @return array<string, string> */
    private function replacements(string $model): array
    {
        $plural = Str::plural($model);
        $key = Str::snake($plural);
        $slug = Str::kebab($plural);
        $title = Str::headline($plural);

        return [
            '{{ model }}' => $model,
            '{{ table }}' => $key,
            '{{ key }}' => $key,
            '{{ uri }}' => "admin/{$slug}",
            '{{ route }}' => "admin.{$slug}",
            '{{ permission }}' => "{$slug}.manage",
            '{{ title }}' => $title,
            '{{ singular }}' => Str::lower(Str::headline($model)),
            '{{ plural }}' => Str::lower($title),
        ];
    }

    /** @param  array<string, string>  $replacements */
    private function render(string $stub, array $replacements): string
    {
        return strtr(File::get(__DIR__."/stubs/feature/{$stub}.stub"), $replacements);
    }

    private function permissionExists(string $permission): bool
    {
        return str_contains(File::get(base_path('config/permissions.php')), "'{$permission}'");
    }

    /** @param  array<string, string>  $r */
    private function addPermission(string $contents, array $r): string
    {
        $line = "        '{$r['{{ permission }}']}' => 'permissions.{$r['{{ permission }}']}',";

        $contents = $this->insertAfterLast($contents, "/^\s*'[\w.-]+' => 'permissions\.[\w.-]+',$/m", $line, 'config/permissions.php', 'the permission list');

        $group = Str::before($r['{{ permission }}'], '.');
        $line = "        '{$group}' => ['permissions' => ['{$r['{{ permission }}']}' => 'manage']],";

        return $this->insertAfterLast($contents, "/^\s*'[\w.-]+' => \['permissions' => \[.*\]\],$/m", $line, 'config/permissions.php', 'the permission groups');
    }

    /** @param  array<string, string>  $r */
    private function addRoute(string $contents, array $r): string
    {
        $line = "Route::gentelella('{$r['{{ uri }}']}', {$r['{{ model }}']}Controller::class, ['except' => ['show', 'reorder', 'saveReorder']]);";
        $contents = $this->insertAfterLast($contents, '/^Route::gentelella\(.*$/m', $line, 'routes/web.php', 'a Route::gentelella() line');

        return $this->addImport($contents, "App\\Http\\Controllers\\Admin\\{$r['{{ model }}']}Controller");
    }

    /** Adds a "use" line to the block of imports, in the order Pint keeps. */
    private function addImport(string $contents, string $class): string
    {
        if (! preg_match('/^(use [^;]+;\n)+/m', $contents, $block, PREG_OFFSET_CAPTURE)) {
            throw new RuntimeException("routes/web.php has no imports. Add this line by hand:\nuse {$class};");
        }

        $imports = array_filter(explode("\n", $block[0][0]));
        $imports[] = "use {$class};";
        usort($imports, fn (string $a, string $b) => strcasecmp(rtrim($a, ';'), rtrim($b, ';')));

        return substr_replace($contents, implode("\n", $imports)."\n", $block[0][1], strlen($block[0][0]));
    }

    /** @param  array<string, string>  $r */
    private function addMenuItem(string $contents, array $r): string
    {
        $line = "            ['label' => 'views.admin.{$r['{{ key }}']}.title', 'route' => '{$r['{{ route }}']}.index', 'icon' => 'edit', 'can' => '{$r['{{ permission }}']}', 'active' => ['{$r['{{ route }}']}.*']],";

        return $this->insertAfterLast($contents, "/^.*'route' => 'admin\.roles\.index'.*$/m", $line, 'config/menu.php', 'the roles item');
    }

    /** @param  array<string, string>  $r */
    private function addBreadcrumbs(string $contents, array $r): string
    {
        return rtrim($contents)."\n".$this->render('breadcrumbs', $r);
    }

    /** @param  array<string, string>  $r */
    private function addTexts(string $contents, array $r): string
    {
        $texts = [
            "views.admin.{$r['{{ key }}']}.title" => $r['{{ title }}'],
            "views.admin.{$r['{{ key }}']}.singular" => $r['{{ singular }}'],
            "views.admin.{$r['{{ key }}']}.plural" => $r['{{ plural }}'],
            "views.admin.{$r['{{ key }}']}.name" => 'Name',
            "views.admin.{$r['{{ key }}']}.create" => "New {$r['{{ singular }}']}",
            "views.admin.{$r['{{ key }}']}.edit" => "Edit {$r['{{ singular }}']}",
            "permissions.{$r['{{ permission }}']}" => "Manage {$r['{{ plural }}']}",
            'permissions.groups.'.Str::before($r['{{ permission }}'], '.') => $r['{{ title }}'],
        ];

        $lines = array_map(
            fn (string $key, string $text) => '  '.json_encode($key, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).': '.json_encode($text, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            array_keys($texts),
            $texts,
        );

        $contents = preg_replace('/\s*}\s*$/', ",\n".implode(",\n", $lines)."\n}\n", $contents, 1, $count);

        if ($count !== 1 || json_decode((string) $contents) === null) {
            throw new RuntimeException('lang/en.json is not a JSON object. Add the texts by hand.');
        }

        return (string) $contents;
    }

    private function insertAfterLast(string $contents, string $pattern, string $line, string $file, string $anchor): string
    {
        if (! preg_match_all($pattern, $contents, $matches, PREG_OFFSET_CAPTURE)) {
            throw new RuntimeException("{$file} has no {$anchor} to add to. Add this line by hand:\n{$line}");
        }

        [$text, $offset] = end($matches[0]);
        $end = $offset + strlen($text);

        return substr($contents, 0, $end)."\n".$line.substr($contents, $end);
    }
}
