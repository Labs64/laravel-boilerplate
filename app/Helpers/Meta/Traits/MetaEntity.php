<?php

namespace App\Helpers\Meta\Traits;

use Illuminate\Support\Arr;
use Illuminate\Support\HtmlString;

trait MetaEntity
{
    public ?string $name = null;

    public mixed $content = null;

    /** @var array<string, mixed> */
    public array $attributes = [];

    /** @param  array<string, mixed>  $attributes */
    public function __construct(?string $name = null, mixed $content = null, array $attributes = [])
    {
        $this->set($name, $content, $attributes);
    }

    /** @param  array<string, mixed>  $attributes */
    public function set(?string $name, mixed $content = null, array $attributes = []): static
    {
        $this->name = $name;
        $this->content = $content;
        $this->attributes = $attributes;

        return $this;
    }

    public function setName(?string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function setContent(mixed $content): static
    {
        $this->content = $content;

        return $this;
    }

    public function setAttribute(string $key, mixed $value = null): static
    {
        Arr::set($this->attributes, $key, $value);

        return $this;
    }

    public function getName(?string $default = null): ?string
    {
        return ($this->name) ? $this->name : $default;
    }

    public function getContent(mixed $default = null): mixed
    {
        return ($this->content) ? $this->content : $default;
    }

    public function getAttribute(string $key, mixed $default = null): mixed
    {
        return Arr::get($this->attributes, $key, $default);
    }

    /**
     * @param  array<string, mixed>  $default
     * @return array<string, mixed>
     */
    public function getAttributes(array $default = []): array
    {
        return ($this->attributes) ? $this->attributes : $default;
    }

    public function isEmpty(): bool
    {
        return ! $this->name || is_null($this->content);
    }

    abstract public function render(): HtmlString|string;

    /**
     * Builds an escaped HTML attribute string, with a leading space.
     */
    /** @param  array<int|string, mixed>  $attributes */
    protected function htmlAttributes(array $attributes): string
    {
        $html = '';

        foreach ($attributes as $key => $value) {
            if (is_null($value)) {
                continue;
            }

            $key = is_int($key) ? $value : $key;
            $html .= ' '.e($key).'="'.e($value).'"';
        }

        return $html;
    }
}
