<?php

namespace App\Helpers\Meta\Entities;

use App\Helpers\Meta\Traits\MetaEntity;
use Illuminate\Support\HtmlString;

class MetaTag
{
    use MetaEntity;

    public function render(): HtmlString|string
    {
        if ($this->isEmpty()) {
            return '';
        }

        $attributes = array_merge(['name' => $this->name, 'content' => $this->content], $this->attributes);

        return new HtmlString('<meta'.$this->htmlAttributes($attributes).'>'.PHP_EOL);
    }
}
