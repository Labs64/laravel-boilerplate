<?php

namespace App\Providers;

use App\Helpers\Meta\Meta;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class MetaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton('meta', function () {
            $meta = new Meta;
            $this->setDefaultMeta($meta);

            return $meta;
        });
    }

    public function boot(): void
    {
        // @meta renders everything, @meta(['title']) only the listed keys.
        Blade::directive('meta', fn (?string $expression) => "<?php echo app('meta')->render({$expression}); ?>");
    }

    protected function setDefaultMeta(Meta $meta): void
    {
        $meta->title(config('meta.defaults.title'));

        foreach (['description', 'keywords', 'author', 'copyright', 'robots'] as $name) {
            $meta->tag($name, config("meta.defaults.{$name}"));
        }

        foreach (['title', 'image', 'description', 'type', 'site_name'] as $name) {
            $meta->property("og:{$name}", config("meta.defaults.og.{$name}"));
        }

        foreach (['title', 'image', 'description', 'card', 'site', 'creator'] as $name) {
            $meta->tag("twitter:{$name}", config("meta.defaults.twitter.{$name}"));
        }

        $dublinCore = [
            'Title' => 'title', 'Description' => 'description', 'Subject' => 'subject',
            'Identifier' => 'identifier', 'Creator' => 'creator', 'Publisher' => 'publisher',
            'RightsHolder' => 'rights_holder', 'Type' => 'type', 'Format' => 'format',
            'Language' => 'language', 'Rights' => 'rights', 'Audience' => 'audience',
        ];

        foreach ($dublinCore as $name => $key) {
            $meta->tag("DC.{$name}", config("meta.defaults.dc.{$key}"));
        }
    }
}
