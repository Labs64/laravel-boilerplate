<?php

namespace App\Providers;

use App\Helpers\ToJs\ToJs;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class ToJsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton('tojs', fn () => new ToJs);
    }

    public function boot(): void
    {
        // @tojs exposes the collected PHP values as window.Laravel. The values
        // are read when the page renders, and escaped for use inside <script>.
        Blade::directive('tojs', fn () => "<?php echo '<script>window.Laravel = '.\Illuminate\Support\Js::from((object) app('tojs')->get()).';</script>'; ?>");
    }
}
