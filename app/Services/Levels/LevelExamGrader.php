<?php

declare(strict_types=1);

namespace App\Services\Levels;

use App\Data\ExamGrade;
use App\Data\ExamItemResult;
use App\Data\PullRequestTopic;
use App\Enums\ExamPart;

/**
 * Grades the level exam (spec, section 8.3): passing needs the minimum in the total and in the adaptive part.
 */
final class LevelExamGrader
{
    public function __construct(
        private readonly float $minTotal,
        private readonly float $minAdaptive,
    ) {}

    /**
     * @param  non-empty-list<ExamItemResult>  $results
     */
    public function grade(array $results): ExamGrade
    {
        $total = $this->average($results);
        $adaptive = $this->average(array_values(array_filter($results, fn (ExamItemResult $result): bool => $result->part === ExamPart::Adaptive)));

        return new ExamGrade(
            coreScore: $this->average(array_values(array_filter($results, fn (ExamItemResult $result): bool => $result->part === ExamPart::Core))),
            adaptiveScore: $adaptive,
            totalScore: $total,
            passed: $total >= $this->minTotal && $adaptive >= $this->minAdaptive,
            failedTopics: $this->failedTopics($results),
        );
    }

    /**
     * @param  list<ExamItemResult>  $results
     */
    private function average(array $results): float
    {
        if ($results === []) {
            return 0.0;
        }

        return round(array_sum(array_map(fn (ExamItemResult $result): float => $result->score, $results)) / count($results), 2);
    }

    /**
     * @param  list<ExamItemResult>  $results
     * @return list<PullRequestTopic>
     */
    private function failedTopics(array $results): array
    {
        $failed = [];

        foreach ($results as $result) {
            if (! $result->passed) {
                $failed[$result->topic->domain.'|'.$result->topic->topic] ??= $result->topic;
            }
        }

        return array_values($failed);
    }
}
