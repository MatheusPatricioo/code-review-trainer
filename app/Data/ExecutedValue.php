<?php

declare(strict_types=1);

namespace App\Data;

/**
 * A value returned by code that really ran, in the two forms PHP printed it.
 */
final readonly class ExecutedValue
{
    public function __construct(
        public string $export,
        public string $json,
    ) {}
}
