<?php

declare(strict_types=1);

/**
 * Zentraler Dispatcher für Pipeline-Events.
 *
 * Erzeugt eine Instanz der übergebenen Event-Klasse, löst die zugehörigen
 * Listener aus dem SubscriberRegistry auf und schickt das Event-Objekt durch
 * die konfigurierte Illuminate\Pipeline\Pipeline. Die finale Stage bestimmt
 * den Rückgabewert von dispatch().
 */
class PipelineDispatcher
{
    /**
     * @param  Pipeline  $pipeline  Die Pipeline, durch die Events geschickt werden.
     * @param  SubscriberRegistry  $registry  Registry, die Events auf ihre Listener abbildet.
     */
    public function __construct(
        protected Pipeline $pipeline,
        protected SubscriberRegistry $registry,
    ) {}

    /**
     * Dispatcht ein Event durch die ihm zugeordnete Listener-Pipeline.
     *
     * @param  string  $eventClass  FQCN der zu dispatchenden Event-Klasse.
     * @param  array  $attributes  Optionale Daten, die dem Konstruktor des Events übergeben werden.
     * @return object Das Ergebnis der Pipeline — in der Regel das (ggf. modifizierte) Event-Objekt.
     */
    public function dispatch(string $eventClass, array $attributes = []): object
    {
        $event = new $eventClass($attributes);

        $listeners = $this->registry->listenersFor($eventClass);

        return $this->pipeline
            ->send($event)
            ->through($listeners)
            ->thenReturn();
    }
}
