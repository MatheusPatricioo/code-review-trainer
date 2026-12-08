<?php

declare(strict_types=1);

namespace App\Services\Reading;

use App\Data\ReadingPromotionReport;
use App\Data\ReadingResult;
use App\Enums\ReadingExerciseType;

/**
 * The criteria for passing to dev_1 (spec, section 4.0), with the values of config/reading.php:
 * accuracy in the recent window, no judged construct below the minimum and the recent explanation average.
 * The level exam comes with feature 7.
 */
final class ReadingPromotionCriteria
{
    /**
     * @param  list<ReadingResult>  $results  training attempts (no warm-ups), oldest first
     */
    public function evaluate(array $results): ReadingPromotionReport
    {
        $criteria = config('reading.promotion');

        $recent = array_slice($results, -$criteria['recent_window']);
        $recentAccuracy = $this->accuracy($recent);

        $constructAccuracies = [];
        $weakConstructs = [];

        foreach ($this->groupByConstruct($results) as $construct => $constructResults) {
            $constructAccuracies[$construct] = $this->accuracy($constructResults);

            if (count($constructResults) >= $criteria['min_attempts_per_construct']
                && $constructAccuracies[$construct] < $criteria['min_construct_accuracy']) {
                $weakConstructs[] = $construct;
            }
        }

        $explanations = array_slice(array_values(array_filter(
            $results,
            fn (ReadingResult $result): bool => $result->type === ReadingExerciseType::ExplainFunction && $result->score !== null,
        )), -$criteria['explanation_window']);

        $explanationAverage = $explanations === []
            ? null
            : round(array_sum(array_map(fn (ReadingResult $result): float => (float) $result->score, $explanations)) / count($explanations), 1);

        return new ReadingPromotionReport(
            attemptsCount: count($results),
            recentAccuracy: $recentAccuracy,
            recentCount: count($recent),
            recentAccuracyMet: count($recent) === $criteria['recent_window'] && $recentAccuracy >= $criteria['min_recent_accuracy'],
            constructAccuracies: $constructAccuracies,
            weakConstructs: $weakConstructs,
            constructsMet: $weakConstructs === [],
            explanationAverage: $explanationAverage,
            explanationCount: count($explanations),
            explanationsMet: count($explanations) === $criteria['explanation_window'] && $explanationAverage >= $criteria['min_explanation_score'],
        );
    }

    /**
     * @param  list<ReadingResult>  $results
     */
    private function accuracy(array $results): float
    {
        if ($results === []) {
            return 0.0;
        }

        return round(count(array_filter($results, fn (ReadingResult $result): bool => $result->isCorrect)) / count($results), 3);
    }

    /**
     * @param  list<ReadingResult>  $results
     * @return array<string, list<ReadingResult>>
     */
    private function groupByConstruct(array $results): array
    {
        $grouped = [];

        foreach ($results as $result) {
            $grouped[$result->construct][] = $result;
        }

        ksort($grouped);

        return $grouped;
    }
}
