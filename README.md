# narraboros/laravel-pipeline-subscribers

Pipeline-Subscriber-Architektur für Laravel. Das Package orchestriert Events, die
über einen **Middleware-Pipeline-Graphen** laufen: Für ein Event wird eine geordnete
Liste von Listenern registriert, die das Event-Objekt nacheinander (durchgereicht an
`$next`) verarbeiten und zurückgeben.

> **Hinweis zum Reifegrad**: Dieses Package befindet sich im Gerüst-Stadium
> (Initial commit). Einige Dateien sind unvollständig bzw. inkonsistent — Details
> siehe Abschnitt [Bekannte Inkonsistenzen](#bekannte-inkonsistenzen). Der real
> funktionierende Einsatz erfolgt derzeit über das in der Haupt-App nachgebildete
> Muster (`App\Subscriber\Subscriber`).

---

## Überblick

Das Package verfolgt ein *Event-Subscriber-Pipeline*-Muster:

1. Eine **Event-Klasse** erbt von `PipelineEvent`.
2. Ein **Subscriber** mappt in seiner statischen `listener()`-Methode das Event
   auf eine geordnete Liste von **Listener-Klassen** (Pipeline-Stages).
3. Beim Auslösen des Events (`event()` bzw. `pipelineEvent()`) wird das
   Event-Objekt durch die Pipeline der Listener geschickt.
4. Jeder **Listener** führt eine Verarbeitung durch und reicht das (mutierte)
   Event an `$next` weiter.

Damit lassen sich Verarbeitungsketten — z. B. Prompt-Aufbau, Deployment-Skripte,
Narrativ-Orchestrierung — deklarativ und erweiterbar definieren.

---

## Installation

### Voraussetzungen

- PHP `^8.3`
- Laravel (mit Service Provider Auto-Discovery)
- `spatie/laravel-package-tools: ^1.16`

### Anbindung als Pfad-Repository

Das Package wird in der Haupt-App als lokales VCS/Pfad-Repository eingebunden:

```jsonc
// root composer.json
{
  "repositories": [
    {
      "type": "path",
      "url": "packages/narraboros/laravel-pipeline-subscribers"
    }
  ],
  "require": {
    "narraboros/laravel-pipeline-subscribers": "dev-main"
  }
}
```

Anschließend:

```bash
composer update narraboros/laravel-pipeline-subscribers
```

Der Service Provider
`LaravelPipelineSubscribersProvider` (extends `Spatie\LaravelPackageTools\PackageServiceProvider`)
wird per Auto-Discovery registriert (siehe `extra.laravel.providers` im `composer.json`).

---

## Verzeichnisstruktur

```
src/
├── Contracts/
│   ├── PipelineListener.php     # Interface für einzelne Pipeline-Stages (Listeners)
│   └── PipelineSubscriber.php   # Basis-Subscriber (reg. Listener am Event-Dispatcher)
├── Dispatcher/
│   └── PipelineDispatcher.php   # Manueller Dispatcher (nutzt SubscriberRegistry)
├── Registry/
│   └── SubscriberRegistry.php   # Registry der Listener je Event (derzeit leer!)
├── Support/
│   └── PipelineEvent.php        # Basisklasse für Events (Dispatchable)
├── config/
│   └── pipeline-subscribers.php # Subscriber-Liste (Platzhalter)
└── LaravelPipelineSubscribersProvider.php  # Spatie-Package-Provider
```

---

## Kernkomponenten

### `Contracts\PipelineListener`

Interface für jede Pipeline-Stage (einen Listener). Es definiert eine einzige
Methode im Middleware-Stil:

```php
interface PipelineListener
{
    public function handle(object $event, Closure $next): object;
}
```

| Parameter | Typ      | Beschreibung                                          |
|-----------|----------|-------------------------------------------------------|
| `$event`  | `object` | Das durch die Pipeline wandernde Event-Objekt.        |
| `$next`   | `Closure`| Callback, das den nächsten Listener (bzw. das Ergebnis) aufruft. |
| **return**| `object` | Muss das (ggf. mutierte) Event-Objekt zurückgeben.    |

> **Wichtig**: Ein Listener darf niemals die Kette abbrechen, ohne `$next($event)`
> aufzurufen — sonst erhalten nachfolgende Stages kein Ergebnis.

**Beispiel** (aus der Haupt-App):

```php
class GitListener
{
    public function handle(DeploymentEvent $event, Closure $next): Event
    {
        $event->deploymentScripts[] = 'git fetch --all';
        $event->deploymentScripts[] = 'git reset --hard origin/main';

        return $next($event);
    }
}
```

### `Support\PipelineEvent`

Abstrakte Basisklasse für alle Events, die durch eine Pipeline laufen. Sie erbt
von `Illuminate\Foundation\Events\Dispatchable` (bietet die statische `dispatch()`) und
`Illuminate\Broadcasting\InteractsWithSockets`.

```php
abstract class PipelineEvent extends Event
{
    use Dispatchable, InteractsWithSockets;
}
```

Konkrete Events überschreiben den Konstruktor, um eigene Daten zu transportieren:

```php
use parzival42codes\LaravelPipelineSubscribers\Support\PipelineEvent;

class DeploymentEvent extends PipelineEvent
{
    public function __construct(
        public array $deploymentScripts,
        public BaseCommand $baseCommand,
    ) {}
}
```

> **Namespace-Hinweis**: In der Haupt-App wird die Basisklasse über
> `parzival42codes\LaravelPipelineSubscribers\Support\PipelineEvent` importiert —
> nicht über den im Package-`composer.json` deklarierten Namespace
> `narraboros\LaravelPipelineSubscribers`. Siehe [Bekannte Inkonsistenzen](#bekannte-inkonsistenzen).

### `Contracts\PipelineSubscriber` (Basis-Subscriber)

Abstrakte Subscriber-Klasse, die Listener am Laravel Event-Dispatcher registriert.

```php
abstract class Subscriber
{
    // Event => [Listener, ...]
    public static function listener(): array;

    public function subscribe(Dispatcher $events): void;

    protected function handle(Dispatcher $events): void {}
}
```

| Methode     | Beschreibung                                                                  |
|-------------|-------------------------------------------------------------------------------|
| `listener()`| Statische Methode. Gibt ein Mapping `[EventClass => [ListenerClass, ...]]` zurück. |
| `subscribe()`| Registriert für jedes Mapping einen Pipeline-Listener über `$events->listen(...)`. Die Closure sendet das Event durch `app(Pipeline::class)` mit den Listenern als `through(...)`. |
| `handle()`  | Hook für zusätzliche Registrierungen (Standard: no-op).                       |

**Beispiel**:

```php
class DeploymentSubscriber extends Subscriber
{
    public static function listener(): array
    {
        return [
            DeploymentEvent::class => [
                GitListener::class,
                InstallListener::class,
                ViteListener::class,
                DatabaseListener::class,
                BashListener::class,
                OneTimeListener::class,
            ],
        ];
    }
}
```

### `Dispatcher\PipelineDispatcher`

Manueller Dispatcher, der ein Event-Objekt anhand einer Registry durch eine
Pipeline schickt.

```php
class PipelineDispatcher
{
    public function __construct(
        protected Pipeline $pipeline,
        protected SubscriberRegistry $registry,
    ) {}

    public function dispatch(string $eventClass, array $attributes = []): object;
}
```

| Parameter   | Typ     | Beschreibung                                        |
|-------------|---------|-----------------------------------------------------|
| `$eventClass` | `string` | FQCN der Event-Klasse.                            |
| `$attributes` | `array`  | Konstruktor-Argumente für das Event.              |
| **return**  | `object`| Ergebnis der Pipeline (`thenReturn()`).             |

> **Achtung**: `SubscriberRegistry::listenersFor()` ist derzeit nicht implementiert
> (Datei ist leer). `PipelineDispatcher` ist daher ohne Vervollständigung nicht
> lauffähig.

### `config/pipeline-subscribers.php`

Config-Datei, die registrierte Subscriber auflistet:

```php
return [
    'subscribers' => [
        TestEventSubscriber::class,
    ],
];
```

> **Hinweis**: `App\Subscriber\Test\TestEventSubscriber` existiert aktuell nicht.
> Die Datei ist ein Platzhalter und wird vom Package-Provider derzeit nicht
> eingelesen (keine Config-Publishing-Logik im Provider).

---

## Auslösen eines Events

In der Haupt-App wird der Helfer `pipelineEvent()` verwendet:

```php
// app/Helpers/helper.php
function pipelineEvent($event, ...$parameter): mixed
{
    $event = new $event(...$parameter);
    event($event);      // Dispatchen → Subscriber-Pipeline läuft
    return $event;      // Das (durch Listener mutierte) Event zurückgeben
}
```

```php
$event = pipelineEvent(BuildDynamicPromptsPipelineEvent::class, $dynamicPipelines, $this);
$dynamicPipelines = $event->pipeline;   // durch Listener ggf. modifiziert
```

Alternativ bietet `PipelineEvent` durch das `Dispatchable`-Trait auch die statische
`dispatch()`. Der vollständige Ablauf:

```
pipelineEvent(Event::class, ...args)
        │
        ▼
new Event(...args)  →  event(Event)  →  Subscriber registriert Listeners
        │                                          │
        │              ┌───────────────────────────┘
        │              ▼
        │   app(Pipeline)->send($event)->through(listeners)->thenReturn()
        │              │
        ▼              ▼
  (mutiertes) Event-Objekt wird zurückgegeben
```

---

## Bekannte Inkonsistenzen

Bei der Begutachtung des aktuellen Initial-Commits wurden folgende Punkte festgestellt.
Diese sollten vor produktivem Einsatz behoben werden:

1. **Namespace-Diskrepanz** — Das `composer.json` deklariert PSR-4
   `narraboros\LaravelPipelineSubscribers\`, die Haupt-App importiert Events aber
   über `parzival42codes\LaravelPipelineSubscribers\Support\PipelineEvent`.
2. **Fehlende Namespace-Deklarationen** — `Contracts/PipelineListener.php`,
   `Contracts/PipelineSubscriber.php` und `Dispatcher/PipelineDispatcher.php`
   enthalten **keine** `namespace`-Deklaration (nur `declare(strict_types=1)`),
   obwohl ihre Klassen `Pipeline`/`Closure`/`SubscriberRegistry` referenzieren.
3. **Leere `SubscriberRegistry`** — Die Datei enthält nur `declare(strict_types=1)`,
   keine Klasse. `PipelineDispatcher` kann daher nicht kompilieren bzw. die
   Methode `listenersFor()` existiert nicht.
4. **Unpassende Beispiel-Config** — `config/pipeline-subscribers.php` referenziert
   `App\Subscriber\Test\TestEventSubscriber`, eine nicht existierende Klasse.
5. **Abweichende Klassen- und Dateinamen** — Die Datei `PipelineSubscriber.php`
   deklariert eine Klasse namens `Subscriber` (nicht `PipelineSubscriber`). Das
   Interface `PipelineListener` selbst ist korrekt benannt.
6. **Tote Rückgabe** in `Subscriber::subscribe()` — Die Closure gibt `thenReturn()`
   zurück; der Rückgabewert von `$events->listen(...)` wird nicht weiterverwendet.
7. **Redundante Implementierung** — Die Haupt-App führt eine eigene Kopie
   (`App\Subscriber\Subscriber`) des Basis-Subscribers, statt das Package zu nutzen.

---

## Roadmap / Vorschläge

- Namespace vereinheitlichen (entweder `narraboros\` oder `parzival42codes\`), in
  allen Dateien, composer.json und App-Imports.
- `SubscriberRegistry` implementieren und `PipelineDispatcher` damit verdrahten.
- Config-Publishing im Provider (`$package->hasConfigFile(...)`).
- Automatische Subscriber-Registrierung aus der Config im Provider (`registeringPackage()`).
- `Subscriber`-Klasse in `PipelineSubscriber` umbenennen, um Dateinamen-Konvention
  einzuhalten.
- Eigenständige Tests (Pest/PHPUnit) für Dispatcher, Registry und Subscriber-Hook.

---

## Lizenz

MIT — siehe `composer.json`.