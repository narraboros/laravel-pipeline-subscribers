<?php

/**
 * Konfiguration für das laravel-pipeline-subscribers Package.
 *
 * 'subscribers' listet alle Subscriber-Klassen auf, die beim Booten des
 * Packages registriert werden sollen. Jede Klasse muss den Subscriber-Vertrag
 * erfüllen (abstrakte Basisklasse Subscriber bzw. Contracts\PipelineSubscriber).
 *
 * Hinweis: Die referenzierte App\Subscriber\Test\TestEventSubscriber-Klasse
 * existiert im Hauptprojekt derzeit nicht — der Eintrag ist ein Platzhalter
 * und muss vor aktivem Gebrauch ersetzt oder die Config publiziert werden.
 */

use App\Subscriber\Test\TestEventSubscriber;

return [
    'subscribers' => [
        TestEventSubscriber::class,
    ],
];
