<?php

declare(strict_types=1);

namespace App\Data;

final readonly class TracedRun
{
    public function __construct(
        public ExecutedValue $result,
        public ExecutionTrace $trace,
    ) {}
}
