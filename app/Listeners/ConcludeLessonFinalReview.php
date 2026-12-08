<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\LessonMastered;
use App\Events\ReviewEvaluated;
use App\Repositories\LessonRepository;
use App\UseCases\Teaching\StartNextRound;

/**
 * The review of a lesson's final pull request decides the lesson: passed, the topic is mastered;
 * failed, a new round starts (new summary, reinforcement and more exercises).
 */
final class ConcludeLessonFinalReview
{
    public function __construct(
        private readonly LessonRepository $lessons,
        private readonly StartNextRound $startNextRound,
    ) {}

    public function handle(ReviewEvaluated $event): void
    {
        $review = $event->review;
        $lesson = $this->lessons->inProgressWithFinalPullRequest($review->pull_request_id);

        if ($lesson === null || $review->passed === null) {
            return;
        }

        if ($review->passed) {
            $this->lessons->markMastered($lesson);
            LessonMastered::dispatch($lesson);

            return;
        }

        $this->startNextRound->execute($lesson);
    }
}
