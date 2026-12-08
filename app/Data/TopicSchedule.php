<?php

declare(strict_types=1);

namespace App\Data;

use Carbon\CarbonImmutable;

/**
 * The spaced repetition state of a topic (spec, section 8.5). The review step points at the interval in use;
 * a topic that lost its mastery has a review due now, so it becomes a priority.
 */
final readonly class TopicSchedule
{
    public function __construct(
        public bool $mastered,
        public int $reviewStep,
        public ?CarbonImmutable $nextReviewAt,
    ) {}

    public function isDue(CarbonImmutable $now): bool
    {
        return $this->nextReviewAt !== null && $this->nextReviewAt->lessThanOrEqualTo($now);
    }
}
