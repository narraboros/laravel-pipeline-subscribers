<?php

declare(strict_types=1);

namespace narraboros\LaravelPipelineSubscribers\Support;

use Event;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;

abstract class PipelineEvent extends Event
{
    use Dispatchable, InteractsWithSockets;
}
