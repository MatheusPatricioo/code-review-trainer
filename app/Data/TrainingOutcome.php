<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\Level;
use App\Enums\Track;
use App\Models\ConceptAnswer;
use App\Models\Review;

/**
 * The result of one training item of any format (a pull request review or a concept challenge answer), as the
 * difficulty and level rules see it.
 */
final readonly class TrainingOutcome
{
    public function __construct(
        public Track $track,
        public Level $level,
        public bool $passed,
        public ?Review $review = null,
    ) {}

    public static function fromReview(Review $review): self
    {
        return new self($review->pullRequest->track, $review->pullRequest->level, (bool) $review->passed, $review);
    }

    public static function fromConceptAnswer(ConceptAnswer $answer): self
    {
        return new self($answer->challenge->track, $answer->challenge->level, (bool) $answer->passed);
    }
}
