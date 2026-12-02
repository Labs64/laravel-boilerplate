<?php

namespace App\Helpers\Meta\Traits;

use App\Helpers\Meta\Entities\MetaProperty;
use App\Helpers\Meta\Entities\MetaTag;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

trait MetaFactory
{
    /** @var array<string, MetaTag|MetaProperty> */
    protected array $meta = [];

    /** @var class-string<MetaTag|MetaProperty> */
    protected string $entity;

    /** @param  array<string, mixed>  $attributes */
    public function set(?string $name = null, mixed $content = null, array $attributes = []): static
    {
        if ($name) {
            $this->meta[$name] = new $this->entity($name, $content, $attributes);
        }

        return $this;
    }

    public function get(string $name): MetaTag|MetaProperty
    {
        return Arr::get($this->meta, $name, new $this->entity);
    }

    public function forget(?string $name = null): static
    {
        if (is_null($name)) {
            $this->meta = [];

            return $this;
        }

        Arr::forget($this->meta, $name);

        return $this;
    }

    /** @param  Collection<int, string>|array<int, string>  $data */
    public function render(Collection|array $data = []): string
    {
        $data = ($data instanceof Collection) ? $data : collect($data);

        $html = '';

        $meta = Arr::dot($this->meta);
        foreach ($meta as $entity) {
            if (! $data->isEmpty()) {
                if (! $data->contains($entity->getName())) {
                    continue;
                }
            }

            $html .= $entity->render();
        }

        return $html;
    }
}
