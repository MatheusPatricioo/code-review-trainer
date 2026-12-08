<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Data\ReviewRecord;
use Carbon\CarbonImmutable;

/**
 * Evaluated reviews as the progress calculations see them.
 */
final class ProgressExamples
{
    public static function review(
        float $score = 8.0,
        string $domain = 'database',
        string $topic = 'n+1 queries',
        string $evaluatedAt = '2026-12-01 10:00:00',
        bool $passed = true,
        ?float $detectionRate = 1.0,
        int $falsePositiveCount = 0,
        bool $verdictCorrect = true,
        ?float $severityAccuracy = 1.0,
        float $speedRatio = 1.0,
        int $timeSpentSeconds = 600,
        int $commentCount = 2,
    ): ReviewRecord {
        return new ReviewRecord(
            evaluatedAt: CarbonImmutable::parse($evaluatedAt),
            domain: $domain,
            topic: $topic,
            finalScore: $score,
            passed: $passed,
            detectionRate: $detectionRate,
            falsePositiveCount: $falsePositiveCount,
            verdictCorrect: $verdictCorrect,
            severityAccuracy: $severityAccuracy,
            speedRatio: $speedRatio,
            timeSpentSeconds: $timeSpentSeconds,
            commentCount: $commentCount,
        );
    }
}
