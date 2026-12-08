<?php

declare(strict_types=1);

namespace App\Data;

use Carbon\CarbonImmutable;

/**
 * One review on the dashboard charts: score and its moving average, speed versus accuracy, detection versus false positives.
 */
final readonly class TimelinePoint
{
    public function __construct(
        public CarbonImmutable $evaluatedAt,
        public float $score,
        public float $movingAverage,
        public float $speedRatio,
        public ?float $detectionRate,
        public int $falsePositiveCount,
    ) {}
}
