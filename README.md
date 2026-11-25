# narraboros/laravel-pipeline-subscribers

A lightweight, controllable **extension system** for Laravel that combines the framework's Event Dispatcher with `Illuminate\Pipeline\Pipeline` to run events through ordered, swappable listener stages.

## Overview

The package turns plain Laravel events into pipeline-driven extension points:

- **`Support\PipelineEvent`** — an event base class that travels through a pipeline and carries the payload.
- **`Contracts\PipelineSubscriber`** — maps each event class to an ordered list of listener (stage) classes and registers that mapping with Laravel's event dispatcher.
- **Listener stages** — plain classes in middleware style that receive the event, mutate it, and forward it via `$next($event)`.
- **`pipelineEvent()`** — a global helper that instantiates an event, dispatches it, and returns the (possibly mutated) instance, with static return-type inference via `@template`.

When the event is dispatched, the registered closure runs it through `Illuminate\Pipeline\Pipeline` using the listener classes as the stage chain.

### Three architectural capabilities

1. **Feature toggling at two levels** — enable or disable a whole feature module by registering or unregistering its `PipelineSubscriber`; or toggle individual stages directly inside `listener()` (e.g. based on config or runtime conditions).
2. **Flexible registration** — subscribe subscribers globally in a service provider, or on demand right before dispatching an event.
3. **Dynamic Pipeline-Builder pattern** — pass an array (e.g. a list of stage classes) inside a `PipelineEvent`, let attached listeners add, remove, or reorder entries, then feed the resulting array into a subsequent `Pipeline`. The main flow stays static and predictable while the executed stages remain fully dynamic.

### Flow

```
                 pipelineEvent(TestEvent::class, ...)
                            │
                            ▼
                 new TestEvent(...) ──► event($event)
                            │
                            ▼
              Event Dispatcher (subscriber closures)
                            │
                            ▼
        Illuminate\Pipeline\Pipeline
        ┌────────────────────────────────────────────────┐
        │ send($event)                                   │
        │  ├─► TestFooListener::handle()  mutates $event │
        │  │    └─► $next($event)                        │
        │  └─► TestBarListener::handle()  mutates $event │
        │       └─► $next($event) → returns event        │
        └────────────────────────────────────────────────┘
                            │
                            ▼
        pipelineEvent() returns the final event instance
```

## Requirements

From `composer.json`:

| Constraint                 | Value            |
|----------------------------|------------------|
| PHP                        | `^8.3`           |
| `spatie/laravel-package-tools` | `^1.16`      |
| PHPUnit (dev)              | `^10.0`          |

No explicit Laravel version constraint is declared in `composer.json`; the package builds on the framework's event and pipeline components. Laravel auto-discovers the service provider through the `extra.laravel.providers` entry, and the global `pipelineEvent()` helper is loaded through `autoload.files`.

## Installation

### Path repository (local development)

```jsonc
{
  "repositories": [
    {
      "type": "path",
      "url": "packages/narraboros/laravel-pipeline-subscribers",
      "options": { "symlink": true }
    }
  ],
  "require": {
    "narraboros/laravel-pipeline-subscribers": "dev-main"
  }
}
```

```bash
composer update narraboros/laravel-pipeline-subscribers
```

### VCS repository

```jsonc
{
  "repositories": [
    {
      "type": "vcs",
      "url": "https://github.com/narraboros/laravel-pipeline-subscribers.git"
    }
  ],
  "require": {
    "narraboros/laravel-pipeline-subscribers": "^1.0"
  }
}
```

### Service provider discovery

The provider is registered automatically through `extra.laravel.providers` in `composer.json` — no manual registration required:

```jsonc
"extra": {
  "laravel": {
    "providers": [
      "Narraboros\\LaravelPipelineSubscribers\\LaravelPipelineSubscribersProvider"
    ]
  }
}
```

## Directory structure

```
src/
├── Contracts/
│   └── PipelineSubscriber.php              # Abstract base subscriber
├── Events/
│   └── Test/
│       └── TestEvent.php                   # Example event (string $test, string $var)
├── Helpers/
│   └── helper.php                          # Global pipelineEvent() helper
├── Pipelines/
│   └── EventListener/
│       ├── TestFooListener.php             # Stage 1: sets $test = 'FooBar abc'
│       └── TestBarListener.php             # Stage 2: sets $test = 'FooBar 123'
├── Subscriber/
│   └── TestEventSubscriber.php             # Example subscriber (TestEvent → Foo, Bar)
├── Support/
│   └── PipelineEvent.php                   # Abstract event base class
└── LaravelPipelineSubscribersProvider.php  # Spatie package service provider
```

## Core components

### `Support\PipelineEvent`

Abstract base class for events that travel through subscriber pipelines. Extends the framework's `Event` class (imported via `use Event;`) and composes the `Dispatchable` and `InteractsWithSockets` traits:

```php
namespace Narraboros\LaravelPipelineSubscribers\Support;

use Event;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;

abstract class PipelineEvent extends Event
{
    use Dispatchable, InteractsWithSockets;
}
```

Concrete events define their payload as constructor-promoted properties:

```php
namespace Narraboros\LaravelPipelineSubscribers\Events\Test;

class TestEvent extends PipelineEvent
{
    public function __construct(public string $test, public string $var) {}
}
```

### `Contracts\PipelineSubscriber`

Abstract base subscriber. The static `listener()` method declares the event-to-stages mapping; `subscribe()` registers one closure per event with Laravel's `Illuminate\Events\Dispatcher`. Each closure runs the event through `app(Pipeline::class)` using the listener classes as stages. The `static::$subscribed` flag guarantees each subscriber is registered only once per process; `handle()` is an overridable post-subscription hook.

```php
abstract class PipelineSubscriber
{
    public static function listener(): array { return []; }

    public function subscribe(Dispatcher $events): void
    {
        // one closure per event; guarded by static::$subscribed
    }

    protected function handle(Dispatcher $events): void {}
}
```

Example (`Subscriber/TestEventSubscriber.php`):

```php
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
```

### Listeners (pipeline stages)

A listener is any class exposing a `handle()` method in middleware style. The shipped stages type-hint the concrete event and return the event instance; each stage must call `$next($event)` to keep the chain running:

```php
class TestFooListener
{
    public function handle(TestEvent $event, Closure $next): Event
    {
        $event->test = 'FooBar abc';

        return $next($event);
    }
}
```

### `pipelineEvent()` helper (`Helpers/helper.php`)

Global function loaded via `autoload.files`, guarded with `function_exists`. It validates the event class, instantiates it with the given parameters, dispatches it through the framework's `event()` helper, and returns the (possibly mutated) instance. The `@template` annotation provides static type inference — `pipelineEvent(TestEvent::class, ...)` resolves to `TestEvent`:

```php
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
```

Throws `RuntimeException` when the event class does not exist.

### `LaravelPipelineSubscribersProvider`

Spatie package service provider (`Spatie\LaravelPackageTools\PackageServiceProvider`), auto-discovered via `extra.laravel.providers`.

| Method                  | Current implementation                                     |
|-------------------------|------------------------------------------------------------|
| `configurePackage()`    | Sets only `$package->name('laravel-pipeline-subscribers')`. |
| `registeringPackage()`  | Empty hook; reserved for container bindings / subscriber registration. |

The package ships no `config/` directory and the provider does not call `hasConfigFile()`, so there is no config publishing and no `vendor:publish` tag. No configuration is required to use the package.

## Usage

### End-to-end example

```php
use Illuminate\Support\Facades\Event;
use Narraboros\LaravelPipelineSubscribers\Events\Test\TestEvent;
use Narraboros\LaravelPipelineSubscribers\Subscriber\TestEventSubscriber;

// 1. Register the subscriber (the provider does not register it automatically)
Event::subscribe(TestEventSubscriber::class);

// 2. Dispatch — the event runs through TestFooListener → TestBarListener
/** @var TestEvent $test */
$test = pipelineEvent(TestEvent::class, 'Foo', 'Bar');

// $test->test === 'FooBar 123' (mutated by both stages)
```

Flow:

1. `pipelineEvent()` instantiates `new TestEvent('Foo', 'Bar')` and calls `event($event)`.
2. The dispatcher invokes the closure registered by `TestEventSubscriber`.
3. The closure runs the event through `app(Pipeline::class)->send($event)->through([TestFooListener::class, TestBarListener::class])->thenReturn()`.
4. Each listener mutates `$event->test` and forwards the event via `$next($event)`.
5. `pipelineEvent()` returns the final event instance.

### Extension & Dynamic Pipeline-Builder pattern

Pass an array of stage classes inside a `PipelineEvent`, let listeners mutate it, and feed the result into a fresh `Pipeline`:

```php
use Closure;
use Illuminate\Pipeline\Pipeline;
use Narraboros\LaravelPipelineSubscribers\Support\PipelineEvent;

/** Event carrying a mutable list of stage classes. */
class BuildStagesEvent extends PipelineEvent
{
    /** @param array<int, class-string> $stages */
    public function __construct(public array $stages = []) {}
}

/** Listener that appends stages and reorders the list. */
class FeatureModuleListener
{
    public function handle(BuildStagesEvent $event, Closure $next): BuildStagesEvent
    {
        $event->stages = [
            AuthenticateStage::class,
            ...$event->stages,
            PersistStage::class,
        ];

        return $next($event);
    }
}

// 1. Collect the stage list dynamically (listeners add/remove/reorder)
$event = pipelineEvent(BuildStagesEvent::class);

// 2. Run an arbitrary payload through the collected stages
$result = app(Pipeline::class)
    ->send($payload)
    ->through($event->stages)
    ->then(fn ($payload) => $payload);
```

The main flow is static and predictable; only the executed stages are dynamic.

## Testing

The package currently ships no `tests/` directory. `phpunit/phpunit: ^10.0` is declared as a dev dependency in `composer.json` in preparation for a test suite.

## License

MIT — see `composer.json` (`"license": "MIT"`).