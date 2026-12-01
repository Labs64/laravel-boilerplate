<?php

namespace App\Providers;

use App\Helpers\Protection\NetLicensing;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class ProtectionProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind('netlicensing', NetLicensing::class);
    }

    public function boot(): void
    {
        // @protection('MODULE') ... @elseprotection('OTHER') ... @else ... @endprotection
        Blade::if('protection', fn (string $productModuleNumber) => auth()->check()
            && auth()->user()->hasAccess($productModuleNumber));
    }
}
