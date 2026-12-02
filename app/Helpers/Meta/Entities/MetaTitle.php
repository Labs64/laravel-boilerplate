<?php

namespace App\Helpers\Meta\Entities;

use App\Helpers\Meta\Traits\MetaEntity;
use Illuminate\Support\HtmlString;

class MetaTitle
{
    use MetaEntity;

    /** @param  array<string, mixed>  $attributes */
    public function __construct(mixed $title = null, array $attributes = [])
    {
        $this->set($title, $attributes);
    }

    /** @param  array<string, mixed>  $attributes */
    public function set(mixed $title, array $attributes = []): static
    {
        $this->name = 'title';
        $this->content = $title;
        $this->attributes = $attributes;

        return $this;
    }

    public function render(): HtmlString|string
    {
        if ($this->isEmpty()) {
            return '';
        }

        $title = (config('meta.title_suffix')) ? $this->content.' '.config('meta.title_suffix') : $this->content;

        return new HtmlString('<title'.$this->htmlAttributes($this->attributes).'>'.e($title).'</title>'.PHP_EOL);
    }
}
