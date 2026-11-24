<?php

declare(strict_types=1);

class PipelineDispatcher
{
    public function __construct(
        protected Pipeline $pipeline,
        protected SubscriberRegistry $registry,
    ) {}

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
