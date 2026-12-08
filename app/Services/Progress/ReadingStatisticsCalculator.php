<?php

declare(strict_types=1);

namespace App\Services\Progress;

use App\Data\ReadingAttemptRecord;
use App\Data\ReadingStatistics;

/**
 * Reading mode numbers for the dashboard: accuracy per exercise type and per construct, and the average time per exercise.
 */
final class ReadingStatisticsCalculator
{
    /**
     * @param  list<ReadingAttemptRecord>  $attempts
     */
    public function calculate(array $attempts): ReadingStatistics
    {
        if ($attempts === []) {
            return new ReadingStatistics([], [], null);
        }

        $totalSeconds = array_sum(array_map(fn (ReadingAttemptRecord $attempt): int => $attempt->durationSeconds, $attempts));

        return new ReadingStatistics(
            accuracyByType: $this->accuracyBy($attempts, fn (ReadingAttemptRecord $attempt): string => $attempt->type->value),
            accuracyByConstruct: $this->accuracyBy($attempts, fn (ReadingAttemptRecord $attempt): string => $attempt->construct),
            averageDurationSeconds: (int) round($totalSeconds / count($attempts)),
        );
    }

    /**
     * @param  list<ReadingAttemptRecord>  $attempts
     * @param  callable(ReadingAttemptRecord): string  $groupOf
     * @return array<string, float>
     */
    private function accuracyBy(array $attempts, callable $groupOf): array
    {
        $resultsByGroup = [];

        foreach ($attempts as $attempt) {
            $resultsByGroup[$groupOf($attempt)][] = $attempt->isCorrect;
        }

        ksort($resultsByGroup);

        return array_map(
            fn (array $results): float => round(count(array_filter($results)) / count($results), 3),
            $resultsByGroup,
        );
    }
}
