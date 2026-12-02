<?php

namespace App\Helpers\Meta\Facades;

use Illuminate\Support\Facades\Facade;

class MetaFacade extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'meta';
    }
}
