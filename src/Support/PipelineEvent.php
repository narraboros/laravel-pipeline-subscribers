<?php

declare(strict_types=1);

namespace Narraboros\LaravelPipelineSubscribers\Support;

use Event;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Abstrakte Basisklasse für Events, die durch Subscriber-Pipelines laufen.
 *
 * Erweitert die Laravel-Event-Basisklasse und kombiniert Dispatchable
 * (statisches Event::dispatch()/dispatchSync()) mit InteractsWithSockets
 * für Broadcasting-Helfer.
 */
abstract class PipelineEvent extends Event
{
    use Dispatchable, InteractsWithSockets;
}
