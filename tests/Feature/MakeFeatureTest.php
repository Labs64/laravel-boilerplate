<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * The generator works on a copy of the files it changes. That the generated
 * code passes "composer check" unchanged is proven by the "generator" job in CI.
 */
class MakeFeatureTest extends TestCase
{
    private const EDITED = ['config/permissions.php', 'config/menu.php', 'routes/web.php', 'routes/breadcrumbs.php', 'lang/en.json'];

    private string $copy;

    private string $original;

    protected function setUp(): void
    {
        parent::setUp();

        $this->original = base_path();
        $this->copy = sys_get_temp_dir().'/make-feature-'.uniqid();

        foreach (self::EDITED as $path) {
            File::ensureDirectoryExists(dirname("{$this->copy}/{$path}"));
            File::copy(base_path($path), "{$this->copy}/{$path}");
        }

        $this->app->setBasePath($this->copy);
    }

    protected function tearDown(): void
    {
        $this->app->setBasePath($this->original);
        File::deleteDirectory($this->copy);

        parent::tearDown();
    }

    public function test_it_writes_the_files_and_wires_the_screen_in(): void
    {
        $this->artisan('app:make-feature', ['name' => 'blog posts'])->assertSuccessful();

        foreach (['app/Models/BlogPost.php', 'database/factories/BlogPostFactory.php', 'app/Http/Controllers/Admin/BlogPostController.php', 'tests/Feature/BlogPostScreenTest.php'] as $path) {
            $this->assertFileExists("{$this->copy}/{$path}");
        }
        $this->assertCount(1, File::glob("{$this->copy}/database/migrations/*_create_blog_posts_table.php"));

        $this->assertStringContainsString("'blog-posts.manage' => 'permissions.blog-posts.manage'", File::get("{$this->copy}/config/permissions.php"));
        $this->assertStringContainsString("'blog-posts' => ['permissions' => ['blog-posts.manage' => 'manage']],", File::get("{$this->copy}/config/permissions.php"));
        $this->assertStringContainsString("'route' => 'admin.blog-posts.index'", File::get("{$this->copy}/config/menu.php"));
        $this->assertStringContainsString("Breadcrumbs::for('admin.blog-posts.index'", File::get("{$this->copy}/routes/breadcrumbs.php"));

        $routes = File::get("{$this->copy}/routes/web.php");
        $this->assertStringContainsString("Route::gentelella('admin/blog-posts', BlogPostController::class", $routes);
        $this->assertStringContainsString("use App\\Http\\Controllers\\Admin\\BlogPostController;\nuse App\\Http\\Controllers\\Admin\\CustomPermissionController;", $routes);

        $texts = json_decode(File::get("{$this->copy}/lang/en.json"), true);
        $this->assertSame('Blog Posts', $texts['views.admin.blog_posts.title']);
        $this->assertSame('Manage blog posts', $texts['permissions.blog-posts.manage']);
        $this->assertSame('Blog Posts', $texts['permissions.groups.blog-posts']);
        $this->assertStringContainsString('can:blog-posts.manage', File::get("{$this->copy}/app/Http/Controllers/Admin/BlogPostController.php"));
    }

    public function test_it_refuses_a_feature_that_exists(): void
    {
        $this->artisan('app:make-feature', ['name' => 'GeneratorSample'])->assertSuccessful();
        $permissions = File::get("{$this->copy}/config/permissions.php");

        $this->artisan('app:make-feature', ['name' => 'GeneratorSample'])->assertFailed();

        $this->assertSame($permissions, File::get("{$this->copy}/config/permissions.php"));
    }

    public function test_a_missing_anchor_changes_nothing(): void
    {
        File::put("{$this->copy}/config/menu.php", "<?php\n\nreturn [];\n");
        $routes = File::get("{$this->copy}/routes/web.php");

        $this->artisan('app:make-feature', ['name' => 'GeneratorSample'])->assertFailed();

        $this->assertSame($routes, File::get("{$this->copy}/routes/web.php"));
        $this->assertFileDoesNotExist("{$this->copy}/app/Models/GeneratorSample.php");
    }

    public function test_it_refuses_a_name_that_is_not_a_class_name(): void
    {
        $this->artisan('app:make-feature', ['name' => '1st-thing'])->assertFailed();

        $this->assertFileDoesNotExist("{$this->copy}/app/Models");
    }
}
