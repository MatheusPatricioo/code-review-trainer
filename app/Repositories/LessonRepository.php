<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Data\PullRequestTopic;
use App\Enums\LessonStatus;
use App\Enums\Level;
use App\Enums\Track;
use App\Models\Lesson;
use App\Models\MistakeSummary;
use App\Models\PullRequest;
use App\Models\Review;
use Carbon\CarbonImmutable;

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

    public function inProgress(Track $track): ?Lesson
    {
        return Lesson::query()->where('track', $track->value)->where('status', LessonStatus::InProgress)->oldest('id')->first();
    }

    public function oldestReviewNeedingLesson(Track $track): ?Review
    {
        return Review::query()
            ->where('needs_lesson', true)
            ->whereHas('pullRequest', fn ($query) => $query->where('track', $track->value))
            ->oldest('id')
            ->first();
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

    /**
     * The lesson whose current final pull request is this one, while the lesson is in progress.
     */
    public function inProgressWithFinalPullRequest(int $pullRequestId): ?Lesson
    {
        return Lesson::query()
            ->where('status', LessonStatus::InProgress)
            ->where('final_pull_request_id', $pullRequestId)
            ->whereColumn('final_pull_request_round', 'round')
            ->first();
    }

    public function assignFinalPullRequest(Lesson $lesson, PullRequest $pullRequest): void
    {
        $lesson->update(['final_pull_request_id' => $pullRequest->id, 'final_pull_request_round' => $lesson->round]);
    }

    /**
     * The highest round among the lessons of a level not mastered yet (0 without any), for the demotion criteria.
     */
    public function highestOpenRound(Track $track, Level $level): int
    {
        return (int) Lesson::query()
            ->where('track', $track->value)
            ->where('level', $level->value)
            ->where('status', LessonStatus::InProgress)
            ->max('round');
    }

    public function startNextRound(Lesson $lesson): void
    {
        $lesson->update(['round' => $lesson->round + 1, 'preparation_error' => null]);
    }

    /**
     * The topic is mastered: the lesson ends and every mistake summary of the topic is overcome.
     */
    /**
     * The topics of the lessons mastered in a period, for the progress report.
     *
     * @return list<PullRequestTopic>
     */
    public function masteredTopicsBetween(CarbonImmutable $start, CarbonImmutable $end): array
    {
        return Lesson::query()
            ->where('status', LessonStatus::Mastered)
            ->where('mastered_at', '>=', $start)
            ->where('mastered_at', '<', $end)
            ->orderBy('mastered_at')
            ->get()
            ->map(fn (Lesson $lesson): PullRequestTopic => new PullRequestTopic($lesson->domain, $lesson->topic))
            ->unique(fn (PullRequestTopic $topic): string => $topic->domain.'|'.$topic->topic)
            ->values()
            ->all();
    }

    public function markMastered(Lesson $lesson): void
    {
        $lesson->update(['status' => LessonStatus::Mastered, 'mastered_at' => now()]);

        MistakeSummary::query()
            ->where('domain', $lesson->domain)
            ->where('topic', $lesson->topic)
            ->update(['overcome' => true]);
    }
}
