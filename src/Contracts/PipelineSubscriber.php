<?php

declare(strict_types=1);

use Illuminate\Events\Dispatcher;
use Illuminate\Pipeline\Pipeline;

abstract class Subscriber
{
    public static function listener(): array
    {
        return [];
    }

    /**
     * Subscriber für die Pipeline Generierung
     */
    public function subscribe(Dispatcher $events): void
    {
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

    protected function handle(Dispatcher $events): void {}
}
