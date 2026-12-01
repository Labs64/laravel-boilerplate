<?php

use App\Providers\AppServiceProvider;
use App\Providers\MetaServiceProvider;
use App\Providers\ProtectionProvider;
use App\Providers\ToJsServiceProvider;

return [
    AppServiceProvider::class,
    ToJsServiceProvider::class,
    MetaServiceProvider::class,
    ProtectionProvider::class,
];
