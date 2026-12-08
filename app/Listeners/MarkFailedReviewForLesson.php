<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\ReviewEvaluated;
use App\Repositories\LessonRepository;
use App\Repositories\LevelExamRepository;

/**
 * A failed review leads to the teaching mode (spec, section 7). The final pull request of a lesson is the exception:
 * failing it goes on with the same lesson instead of starting another. A level exam review does not stop the exam:
 * a failed exam makes the reinforcement at the end (feature 7 decisions).
 */
final class MarkFailedReviewForLesson
{
    public function __construct(
        private readonly LessonRepository $lessons,
        private readonly LevelExamRepository $exams,
    ) {}

    public function handle(ReviewEvaluated $event): void
    {
        $review = $event->review;

        if ($review->passed !== false
            || $this->lessons->isFinalPullRequestOfALesson($review->pull_request_id)
            || $this->exams->isExamPullRequest($review->pull_request_id)) {
            return;
        }

        $this->lessons->markNeedsLesson($review);
    }
}
