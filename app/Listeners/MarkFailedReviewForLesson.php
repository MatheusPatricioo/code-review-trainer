<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\ReviewEvaluated;
use App\Repositories\LessonRepository;

/**
 * A failed review leads to the teaching mode (spec, section 7). The final pull request of a lesson is the exception:
 * failing it goes on with the same lesson instead of starting another.
 */
final class MarkFailedReviewForLesson
{
    public function __construct(private readonly LessonRepository $lessons) {}

    public function handle(ReviewEvaluated $event): void
    {
        $review = $event->review;

        if ($review->passed !== false || $this->lessons->isFinalPullRequestOfALesson($review->pull_request_id)) {
            return;
        }

        $this->lessons->markNeedsLesson($review);
    }
}
