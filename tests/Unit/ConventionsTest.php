<?php

namespace Tests\Unit;

use Illuminate\Routing\Route;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route as Router;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Security rules from AGENTS.md that can be checked automatically.
 */
class ConventionsTest extends TestCase
{
    /** Files that print unescaped HTML, with the number of places. Check new ones carefully. */
    private const RAW_OUTPUT = [
        'resources/views/admin/sections/header.blade.php' => 1,
        'resources/views/auth/layouts/auth.blade.php' => 1,
        'resources/views/components/icon.blade.php' => 1,
        'resources/views/layouts/shell.blade.php' => 1,
        'resources/views/legal.blade.php' => 1,
    ];

    /** Routes of this application, including the CRUD screens it registers. */
    private function applicationRoutes(): Collection
    {
        return collect(Router::getRoutes()->getRoutes())
            ->filter(fn (Route $route) => Str::startsWith($route->getActionName(), 'App\\'));
    }

    private function describe(Collection $routes): array
    {
        return $routes->map(fn (Route $route) => implode('|', $route->methods()).' '.$route->uri())->values()->all();
    }

    /** @return Collection<string, string> contents of the files, keyed by their path in the project */
    private function sources(string ...$directories): Collection
    {
        return collect($directories)
            ->flatMap(fn (string $directory) => File::allFiles(base_path($directory)))
            ->mapWithKeys(fn ($file) => [Str::after($file->getPathname(), base_path().'/') => $file->getContents()]);
    }

    public function test_every_admin_route_requires_the_admin_middleware(): void
    {
        $admin = collect(Router::getRoutes()->getRoutes())
            ->filter(fn (Route $route) => $route->uri() === 'admin' || Str::startsWith($route->uri(), 'admin/'));

        $this->assertGreaterThan(10, $admin->count());
        $this->assertSame([], $this->describe($admin->reject(fn (Route $route) => in_array('admin', $route->gatherMiddleware(), true))));
    }

    public function test_every_admin_screen_asks_for_its_permission(): void
    {
        $screens = collect(Router::getRoutes()->getRoutes())
            ->filter(fn (Route $route) => $route->uri() === 'admin' || Str::startsWith($route->uri(), 'admin/'))
            // Any administration permission opens the admin group, so each route asks for its own,
            // the dashboard and its data included. The log viewer asks through its own gate.
            ->reject(fn (Route $route) => Str::startsWith($route->uri(), 'admin/log-viewer'));

        $this->assertGreaterThan(10, $screens->count());
        $this->assertSame([], $this->describe($screens->reject(
            fn (Route $route) => collect($route->gatherMiddleware())->contains(fn ($middleware) => is_string($middleware) && Str::startsWith($middleware, 'can:'))
        )));
    }

    public function test_routes_that_change_data_are_protected_against_forged_requests(): void
    {
        $writing = $this->applicationRoutes()
            ->filter(fn (Route $route) => array_diff($route->methods(), ['GET', 'HEAD', 'OPTIONS']) !== []);

        $this->assertGreaterThan(5, $writing->count());
        // The "web" group carries the CSRF protection.
        $this->assertSame([], $this->describe($writing->reject(
            fn (Route $route) => in_array('web', $route->gatherMiddleware(), true) && $route->excludedMiddleware() === []
        )));
    }

    public function test_changing_actions_cannot_be_called_with_get(): void
    {
        $actions = ['store', 'update', 'destroy', 'restoreUser', 'logout', 'register', 'reset'];

        $this->assertSame([], $this->describe($this->applicationRoutes()->filter(
            fn (Route $route) => in_array('GET', $route->methods(), true) && in_array($route->getActionMethod(), $actions, true)
        )));
    }

    public function test_the_environment_is_only_read_in_configuration_files(): void
    {
        $offenders = $this->sources('app', 'bootstrap', 'database', 'routes', 'resources/views')
            ->reject(fn (string $code, string $path) => Str::startsWith($path, 'bootstrap/cache/'))
            ->filter(fn (string $code) => preg_match('/(?<![\w>:$])env\(/', $code) === 1);

        $this->assertSame([], $offenders->keys()->all());
    }

    public function test_email_addresses_are_compared_without_case(): void
    {
        // whereEmail() and "unique:users" compare with case on SQLite and PostgreSQL.
        $offenders = $this->sources('app', 'database', 'routes')
            ->filter(fn (string $code) => preg_match('/->whereEmail\(|::whereEmail\(|unique:users|Rule::unique\(\'users\'\)/', $code) === 1);

        $this->assertSame([], $offenders->keys()->all());
    }

    public function test_models_are_never_unguarded(): void
    {
        $offenders = $this->sources('app')
            ->filter(fn (string $code) => preg_match('/\$guarded\s*=\s*\[\s*\]|::unguard\(/', $code) === 1);

        $this->assertSame([], $offenders->keys()->all());
    }

    public function test_javascript_writes_text_instead_of_markup(): void
    {
        $offenders = $this->sources('resources/js')
            ->filter(fn (string $code) => preg_match('/\b(?:innerHTML|outerHTML|insertAdjacentHTML|document\.write)\b/', $code) === 1);

        $this->assertSame([], $offenders->keys()->all());
    }

    public function test_unescaped_output_is_limited_to_reviewed_places(): void
    {
        $found = $this->sources('resources/views')
            ->map(fn (string $code) => substr_count($code, '{!!'))
            ->filter()
            ->sortKeys()
            ->all();

        $this->assertSame(self::RAW_OUTPUT, $found);
    }

    public function test_env_example_ships_no_licensing_credentials(): void
    {
        $env = (string) file_get_contents(dirname(__DIR__, 2).'/.env.example');

        foreach (['NETLICENSING_APIKEY', 'NETLICENSING_PRODUCT_NUMBER', 'NETLICENSING_PRODUCT_MODULE_NUMBER', 'NETLICENSING_PRICING_MODULE_NUMBER'] as $name) {
            $this->assertMatchesRegularExpression('/^'.$name.'=$/m', $env, "{$name} must be empty in .env.example");
        }

        $this->assertStringNotContainsString('LB-DEMO', $env);
    }
}
