<?php

use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;
use App\Providers\MetaServiceProvider;
use App\Providers\ProtectionProvider;

return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    MetaServiceProvider::class,
    ProtectionProvider::class,
];
