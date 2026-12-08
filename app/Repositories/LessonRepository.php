<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\LessonStatus;
use App\Models\Lesson;
use App\Models\Review;

final class LessonRepository
{
    public function isFinalPullRequestOfALesson(int $pullRequestId): bool
    {
        return Lesson::query()->where('final_pull_request_id', $pullRequestId)->exists();
    }

    public function markNeedsLesson(Review $review): void
    {
        $review->update(['needs_lesson' => true]);
    }

    public function inProgress(): ?Lesson
    {
        return Lesson::query()->where('status', LessonStatus::InProgress)->oldest('id')->first();
    }

    public function oldestReviewNeedingLesson(): ?Review
    {
        return Review::query()->where('needs_lesson', true)->oldest('id')->first();
    }

    /**
     * Creates the lesson for a failed review, with the topic and difficulty of its pull request.
     */
    public function createFor(Review $review): Lesson
    {
        $pullRequest = $review->pullRequest;

        $lesson = Lesson::query()->create([
            'review_id' => $review->id,
            'track' => $pullRequest->track->value,
            'level' => $pullRequest->level->value,
            'domain' => $pullRequest->domain,
            'topic' => $pullRequest->topic,
            'difficulty' => $pullRequest->difficulty,
            'status' => LessonStatus::InProgress,
            'round' => 1,
        ]);

        $review->update(['needs_lesson' => false]);

        return $lesson;
    }

    public function markPreparationFailed(Lesson $lesson, string $reason): void
    {
        $lesson->update(['preparation_error' => $reason]);
    }

    public function clearPreparationError(Lesson $lesson): void
    {
        $lesson->update(['preparation_error' => null]);
    }

    /**
     * @param  list<string>  $messages
     */
    public function saveExplanation(Lesson $lesson, array $messages): void
    {
        $lesson->update([
            $lesson->round === 1 ? 'explanation' : 'reinforcement' => $messages,
            'explained_round' => $lesson->round,
        ]);
    }
}
