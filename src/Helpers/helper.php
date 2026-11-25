<?php

declare(strict_types=1);

use Narraboros\LaravelPipelineSubscribers\Support\PipelineEvent;

if (!function_exists('pipelineEvent')) {
    /**
     * @template TEvent of PipelineEvent
     *
     * @param  class-string<TEvent>  $event
     * @param  mixed  ...$parameter
     * @return TEvent
     */
    function pipelineEvent($event, ...$parameter): mixed
    {
        if (!class_exists($event)) {
            throw new RuntimeException("Event {$event} does not exist");
        }

        $event = new $event(...$parameter);
        event($event);

        return $event;
    }
}
