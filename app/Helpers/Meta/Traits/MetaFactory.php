<?php

namespace App\Helpers\Meta\Traits;

use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

trait MetaFactory
{
    protected $meta = [];

    protected $entity;

    public function set($name = null, $content = null, $attributes = [])
    {
        if ($name) {
            $this->meta[$name] = new $this->entity($name, $content, $attributes);
        }

        return $this;
    }

    public function get($name)
    {
        return Arr::get($this->meta, $name, new $this->entity);
    }

    public function forget($name = null)
    {
        if (is_null($name)) {
            $this->meta = [];
        }

        Arr::forget($this->meta, $name);

        return $this;
    }

    public function render($data = [])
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
