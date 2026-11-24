<?php

declare(strict_types=1);

namespace narraboros\LaravelPipelineSubscribers;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class LaravelPipelineSubscribersProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        /*
         * Hier registrierst du dein Package bei Spatie.
         * Der Name sollte mit dem Package-Namen übereinstimmen.
         */
        $package->name('laravel-pipeline-subscribers');
    }

    public function registeringPackage(): void
    {
        // Dieser Hook wird nun von Spatie korrekt aufgerufen
    }
}
