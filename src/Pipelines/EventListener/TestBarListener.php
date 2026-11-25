<?php

declare(strict_types=1);

namespace Narraboros\LaravelPipelineSubscribers\Pipelines\EventListener;

use Closure;
use Event;
use Narraboros\LaravelPipelineSubscribers\Events\Test\TestEvent;

class TestBarListener
{
    /**
     *  Prüfung des Zugriff zum Projekt
     */
    public function handle(TestEvent $event, Closure $next): Event
    {
        $event->test = 'FooBar 123';

        return $next($event);
    }
}
