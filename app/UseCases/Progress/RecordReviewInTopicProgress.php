<?php

declare(strict_types=1);

namespace App\UseCases\Progress;

use App\Models\Review;
use App\Repositories\TopicProgressRepository;
use App\Services\Progress\SpacedRepetitionScheduler;

/**
 * An evaluated review counts on the progress of its pull request's topic: right or wrong, the new average score
 * and the spaced repetition (a failed review starts the ladder again; a due review passed moves it up), kept in the topic history.
 */
final class RecordReviewInTopicProgress
{
    public function __construct(
        private readonly TopicProgressRepository $repository,
        private readonly SpacedRepetitionScheduler $scheduler,
    ) {}

    public function execute(Review $review): void
    {
        $pullRequest = $review->pullRequest;
        $progress = $this->repository->findOrNew($pullRequest->track->value, $pullRequest->level->value, $pullRequest->domain, $pullRequest->topic);

        $previousCount = $progress->reviewCount();
        $progress->average_score = round(($progress->average_score * $previousCount + (float) $review->final_score) / ($previousCount + 1), 2);

        if ($review->passed) {
            $progress->correct_count++;
        } else {
            $progress->wrong_count++;
        }

        $now = now()->toImmutable();
        $wasDue = $progress->schedule()->isDue($now);
        $progress->last_trained_at = $now;
        $progress->applySchedule($this->scheduler->afterReview($progress->schedule(), (bool) $review->passed, $now, $review->confidence));

        $this->repository->saveAfterReview($progress, $review->id, (bool) $review->passed, $wasDue);
    }
}
