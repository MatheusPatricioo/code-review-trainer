<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\Level;
use App\Enums\Track;

/**
 * The profile counters of one track and level (spec, section 8.6). They are only statistics: nothing depends on them.
 */
final readonly class LevelActivity
{
    public function __construct(
        public Track $track,
        public Level $level,
        public int $reviews,
        public int $passedReviews,
        public int $levelExams,
        public int $passedLevelExams,
        public int $solvedExercises,
        public int $masteredTopics,
        // Spec 8.6: real bugs (spec 5.6) whose problem I pointed out in the review.
        public int $realBugsFound = 0,
        // Spec 8.6: pull requests I opened as the author (Git mode).
        public int $authorPullRequests = 0,
    ) {}

    /**
     * Passed reviews ÷ reviews, or null without any review.
     */
    public function approvalRate(): ?float
    {
        return $this->reviews === 0 ? null : $this->passedReviews / $this->reviews;
    }
}
