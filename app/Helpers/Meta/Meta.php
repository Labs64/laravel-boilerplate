<?php

namespace App\Helpers\Meta;

use App\Helpers\Meta\Entities\MetaTitle;
use App\Helpers\Meta\Factories\MetaPropertyFactory;
use App\Helpers\Meta\Factories\MetaTagFactory;

class Meta
{
    protected MetaTitle $title;

    protected MetaTagFactory $tagFactory;

    protected MetaPropertyFactory $propertyFactory;

    public function __construct()
    {
        $this->title = new MetaTitle;
        $this->tagFactory = new MetaTagFactory;
        $this->propertyFactory = new MetaPropertyFactory;
    }

    /** @param  array<string, mixed>  $attributes */
    public function title(mixed $title = null, array $attributes = []): MetaTitle
    {
        if ($title) {
            $this->title->set($title, $attributes);
        }

        return $this->title;
    }

    /** @param  array<string, mixed>  $attributes */
    public function tag(?string $name = null, mixed $content = null, array $attributes = []): MetaTagFactory
    {
        return $this->tagFactory->set($name, $content, $attributes);
    }

    /** @param  array<string, mixed>  $attributes */
    public function property(?string $name = null, mixed $content = null, array $attributes = []): MetaPropertyFactory
    {
        return $this->propertyFactory->set($name, $content, $attributes);
    }

    /**
     * Everything, or only the listed keys ("title,description" or a list).
     *
     * @param  string|array<int, string>  $keys
     */
    public function render(string|array $keys = []): string
    {
        $keys = is_string($keys) ? explode(',', str_replace(['(', ')', '[', ']'], '', $keys)) : $keys;

        $keys = collect($keys);

        $html = ($keys->isEmpty() || $keys->contains('title')) ? $this->title->render() : '';
        $html .= $this->tagFactory->render($keys);
        $html .= $this->propertyFactory->render($keys);

        return $html;
    }
}
