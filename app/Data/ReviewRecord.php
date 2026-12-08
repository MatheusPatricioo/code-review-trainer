<?php

declare(strict_types=1);

namespace App\Data;

use Carbon\CarbonImmutable;

/**
 * One evaluated review, as the progress calculations see it (spec, section 8.1).
 * The detection rate is null on a pull request without issues: there was nothing to detect.
 */
final readonly class ReviewRecord
{
    public function __construct(
        public CarbonImmutable $evaluatedAt,
        public string $domain,
        public string $topic,
        public float $finalScore,
        public bool $passed,
        public ?float $detectionRate,
        public int $falsePositiveCount,
        public bool $verdictCorrect,
        public ?float $severityAccuracy,
        public float $speedRatio,
        public int $timeSpentSeconds,
        public int $commentCount = 0,
    ) {}
}
