<?php

declare(strict_types=1);

namespace App\UseCases\Progress;

use App\Models\Review;
use App\Repositories\TopicProgressRepository;

/**
 * An evaluated review counts on the progress of its pull request's topic: right or wrong, and the new average score.
 */
final class RecordReviewInTopicProgress
{
    public function __construct(private readonly TopicProgressRepository $repository) {}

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

        $progress->last_trained_at = now();

        $this->repository->save($progress);
    }
}
