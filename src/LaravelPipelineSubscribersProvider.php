<?php

declare(strict_types=1);

namespace Narraboros\LaravelPipelineSubscribers;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

/**
 * Service-Provider des laravel-pipeline-subscribers Packages.
 *
 * Erweitert den Spatie-PackageServiceProvider und übernimmt die
 * Paket-Registrierung (Name, Config-Publishing usw.) über das Package-Objekt.
 */
class LaravelPipelineSubscribersProvider extends PackageServiceProvider
{
    /**
     * Konfiguriert das Package im Spatie-Autodiscovery-Prozess.
     *
     * @param  Package  $package  Das Spatie-Package-Objekt zur Registrierung.
     */
    public function configurePackage(Package $package): void
    {
        /*
         * Hier registrierst du dein Package bei Spatie.
         * Der Name sollte mit dem Package-Namen übereinstimmen.
         */
        $package->name('laravel-pipeline-subscribers');
    }

    /**
     * Hook, der beim Registrieren des Service-Providers aufgerufen wird.
     *
     * Hier können Container-Bindungen und Subscriber-Registrierungen
     * vorgenommen werden, sobald die Registry implementiert ist.
     */
    public function registeringPackage(): void
    {
        // Dieser Hook wird nun von Spatie korrekt aufgerufen
    }
}
