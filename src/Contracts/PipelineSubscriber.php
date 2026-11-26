<?php

declare(strict_types=1);

namespace Narraboros\LaravelPipelineSubscribers\Contracts;

use Illuminate\Events\Dispatcher;
use Illuminate\Pipeline\Pipeline;
use Narraboros\LaravelPipelineSubscribers\Support\PipelineEvent;

/**
 * Abstract base class for pipeline subscribers.
 *
 * Maps event classes to ordered listener pipelines via listener() and
 * registers them on Laravel's Event Dispatcher.
 */
abstract class PipelineSubscriber
{
    /**
     * Tracks registered subscribers per Dispatcher instance to prevent
     * duplicate registration within the same process while staying test-safe.
     *
     * @var array<string, true>
     */
    protected static array $subscribed = [];

    /**
     * Returns the event-to-pipeline stage mapping for this subscriber.
     *
     * @return array<class-string<PipelineEvent>, array<int, class-string>>
     */
    public static function listener(): array
    {
        return [];
    }

    /**
     * Registers all configured event pipelines on the given dispatcher.
     */
    public function subscribe(Dispatcher $events): void
    {
        $key = spl_object_id($events).':'.static::class;

        if (isset(static::$subscribed[$key])) {
            return;
        }

        static::$subscribed[$key] = true;

        foreach (static::listener() as $eventClass => $pipeline) {
            if ($pipeline === []) {
                continue;
            }

            $events->listen(
                $eventClass,
                static function (PipelineEvent $event) use ($pipeline): PipelineEvent {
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
     * Optional hook executed after all listeners have been registered.
     */
    protected function handle(Dispatcher $events): void {}
}