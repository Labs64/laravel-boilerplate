<?php

namespace App\Providers;

use App\Helpers\Protection\FakeLicensing;
use App\Helpers\Protection\NetLicensing;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class ProtectionProvider extends ServiceProvider
{
    public function register(): void
    {
        // NETLICENSING_DRIVER=fake answers from the configuration, for development and tests.
        $this->app->bind('netlicensing', fn () => config('protection.driver') === 'fake' ? new FakeLicensing : new NetLicensing);
    }

    public function boot(): void
    {
        // @protection('MODULE') ... @elseprotection('OTHER') ... @else ... @endprotection
        Blade::if('protection', fn (string $productModuleNumber) => auth()->check()
            && auth()->user()->hasAccess($productModuleNumber));
    }
}
