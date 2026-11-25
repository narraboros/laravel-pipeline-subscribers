<?php

namespace Narraboros\LaravelPipelineSubscribers\Events\Test;

use Narraboros\LaravelPipelineSubscribers\Support\PipelineEvent;

class TestEvent extends PipelineEvent {

    public function __construct(public string $test, public string $var) {}

}
