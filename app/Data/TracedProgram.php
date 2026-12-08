<?php

declare(strict_types=1);

namespace App\Data;

/**
 * A program ready for the code-runner, with the marker that separates its result from the trace in the output.
 */
final readonly class TracedProgram
{
    public function __construct(
        public string $code,
        public string $traceMarker,
    ) {}
}
