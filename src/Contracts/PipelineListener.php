<?php

declare(strict_types=1);

interface PipelineListener
{
    public function handle(object $event, Closure $next): object;
}
