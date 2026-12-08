<?php

declare(strict_types=1);

namespace App\Data;

/**
 * Shares from 0 to 1; null when there was nothing to measure.
 */
final readonly class JudgementAccuracy
{
    public function __construct(
        public ?float $verdictAccuracy,
        public ?float $severityAccuracy,
    ) {}
}
