<?php

declare(strict_types=1);

namespace Narraboros\LaravelPipelineSubscribers\Contracts;

use Event;
use Illuminate\Events\Dispatcher;
use Illuminate\Pipeline\Pipeline;

/**
 * Abstrakte Basisklasse für Pipeline-Subscriber.
 *
 * Ein Subscriber definiert über listener() eine statische Zuordnung von
 * Event-Klassen zu ihren Listener-Pipelines. subscribe() registriert diese
 * Zuordnung beim Laravel-Event-Dispatcher: Beim Dispatchen eines Events wird
 * das Event-Objekt über die konfigurierte Illuminate\Pipeline\Pipeline
 * geschickt und von jeder gelisteten Listener-Stage nacheinander verarbeitet.
 */
abstract class PipelineSubscriber
{

    static array $subscribed;

    /**
     * Liefert die statische Event-Listener-Zuordnung des Subscribers.
     *
     * @return array<string, array<int, class-string>> Map von Event-Klassen
     *                                                 auf ihre Listener-Ketten.
     */
    public static function listener(): array
    {
        return [];
    }

    /**
     * Subscriber für die Pipeline Generierung.
     *
     * Registriert für jedes Event aus listener() einen Listener, der das
     * Event durch die konfigurierte Pipeline-Stage-Kette schickt, und ruft
     * anschließend den überschreibbaren Hook handle() auf.
     *
     * @param  Dispatcher  $events  Der Laravel-Event-Dispatcher.
     */
    public function subscribe(Dispatcher $events): void
    {
        if (isset(static::$subscribed[static::class]))        {
            return;
        }

        static::$subscribed[static::class] = true;

        foreach (static::listener() as $event => $pipeline) {
            $events->listen(
                $event,
                function (Event $event) use ($pipeline) {
                    return app(Pipeline::class)
                        ->send($event)
                        ->through($pipeline)
                        ->thenReturn();
                }
            );
        }

        $this->handle($events);
    }

    /**
     * Hook für Subklassen, der nach der Subskription aller Listener läuft.
     *
     * @param  Dispatcher  $events  Der Laravel-Event-Dispatcher.
     */
    protected function handle(Dispatcher $events): void {}
}
