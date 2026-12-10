<?php

declare(strict_types=1);

namespace App\Data;

/**
 * Feature 12: the finished code exercises the format planner looks at.
 */
final readonly class ExerciseFormatHistory
{
    /**
     * @param  list<ExerciseOutcome>  $recentOfLevel  most recent first, of the current level and track
     */
    public function __construct(
        public array $recentOfLevel = [],
        // The last one of the same concept (domain and topic), for the mastery proof.
        public ?ExerciseOutcome $lastOfConcept = null,
        // The last one of any level: a change of format is always explained.
        public ?ExerciseOutcome $last = null,
    ) {}
}
