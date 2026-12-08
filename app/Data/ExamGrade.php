<?php

declare(strict_types=1);

namespace App\Data;

/**
 * The result of a level exam. The core score is the one compared between attempts.
 */
final readonly class ExamGrade
{
    /**
     * @param  list<PullRequestTopic>  $failedTopics
     */
    public function __construct(
        public float $coreScore,
        public float $adaptiveScore,
        public float $totalScore,
        public bool $passed,
        public array $failedTopics,
    ) {}
}
