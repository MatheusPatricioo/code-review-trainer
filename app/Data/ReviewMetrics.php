<?php

declare(strict_types=1);

namespace App\Data;

/**
 * The metrics of one review (spec, section 6). Rates and scores go from 0 to 1;
 * null means there was nothing to measure (for example, no comment found an issue).
 */
final readonly class ReviewMetrics
{
    public function __construct(
        public float $detectionRate,
        public int $falsePositiveCount,
        public ?float $explanationScore,
        public ?float $severityAccuracy,
        public bool $verdictCorrect,
        public ?float $commentQuality,
        public float $prioritizationScore,
        public float $noiseRatio,
        public float $actionabilityScore,
        public float $conceptAnswerScore,
        public float $speedRatio,
        public bool $hasIssues,
        public bool $hasSeriousIssue,
    ) {}
}
