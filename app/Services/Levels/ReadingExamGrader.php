<?php

declare(strict_types=1);

namespace App\Services\Levels;

use App\Data\ReadingExamGrade;
use App\Data\ReadingExamItemResult;
use App\Enums\ExamPart;

/**
 * Grades the reading level exam (feature 7 decisions): the minimum accuracy in the total and in the adaptive part.
 */
final class ReadingExamGrader
{
    public function __construct(
        private readonly float $minTotalAccuracy,
        private readonly float $minAdaptiveAccuracy,
    ) {}

    /**
     * @param  non-empty-list<ReadingExamItemResult>  $results
     */
    public function grade(array $results): ReadingExamGrade
    {
        $total = $this->accuracy($results);
        $adaptive = $this->accuracy(array_values(array_filter($results, fn (ReadingExamItemResult $result): bool => $result->part === ExamPart::Adaptive)));

        $failed = [];

        foreach ($results as $result) {
            if (! $result->isCorrect && ! in_array($result->construct, $failed, true)) {
                $failed[] = $result->construct;
            }
        }

        return new ReadingExamGrade($total, $adaptive, $total >= $this->minTotalAccuracy && $adaptive >= $this->minAdaptiveAccuracy, $failed);
    }

    /**
     * @param  list<ReadingExamItemResult>  $results
     */
    private function accuracy(array $results): float
    {
        if ($results === []) {
            return 0.0;
        }

        return round(count(array_filter($results, fn (ReadingExamItemResult $result): bool => $result->isCorrect)) / count($results), 3);
    }
}
