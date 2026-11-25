<?php

namespace Narraboros\LaravelPipelineSubscribers\Subscriber;

use Narraboros\LaravelPipelineSubscribers\Contracts\PipelineSubscriber;
use Narraboros\LaravelPipelineSubscribers\Events\Test\TestEvent;
use Narraboros\LaravelPipelineSubscribers\Pipelines\EventListener\TestBarListener;
use Narraboros\LaravelPipelineSubscribers\Pipelines\EventListener\TestFooListener;

class TestEventSubscriber extends PipelineSubscriber
{
    public static function listener(): array
    {
        return [
            TestEvent::class => [
                TestFooListener::class,
                TestBarListener::class,
            ],
        ];
    }
}
