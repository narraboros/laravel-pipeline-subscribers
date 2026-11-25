<?php

declare(strict_types=1);

namespace Narraboros\LaravelPipelineSubscribers\Pipelines\EventListener;

use Closure;
use Event;
use Narraboros\LaravelPipelineSubscribers\Events\Test\TestEvent;

class TestFooListener
{
    /**
     *  Prüfung des Zugriff zum Projekt
     */
    public function handle(TestEvent $event, Closure $next): Event
    {
        $event->test = 'FooBar abc';

        return $next($event);
    }
}
