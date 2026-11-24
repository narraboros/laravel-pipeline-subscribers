<?php

declare(strict_types=1);

/**
 * Vertrag für eine einzelne Stage innerhalb einer Event-gebundenen Pipeline.
 *
 * Implementierungen erhalten das Event-Objekt und die nächste Closure und
 * müssen das (ggf. modifizierte) Event an die nächste Stage weiterreichen,
 * indem sie $next($event) aufrufen. Wird das Event zurückgegeben, ohne
 * $next() aufzurufen, bricht die restliche Kette ab.
 */
interface PipelineListener
{
    /**
     * Verarbeitet das Event innerhalb der Pipeline und reicht es an die
     * nächste Stage weiter.
     *
     * @param  object  $event  Das Event-Objekt, das durch die Pipeline wandert.
     * @param  Closure  $next  Die nächste Pipeline-Stage als Callable.
     * @return object Das (ggf. veränderte) Event-Objekt.
     */
    public function handle(object $event, Closure $next): object;
}
