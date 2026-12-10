<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Data\PullRequestTopic;
use App\Data\TopicStanding;
use App\Enums\Level;
use App\Enums\Track;
use App\Models\TopicProgress;
use App\Models\TopicReviewEvent;

final class TopicProgressRepository
{
    /**
     * The progress of a topic, new (and not saved yet) when I never trained it.
     */
    public function findOrNew(string $track, string $level, string $domain, string $topic): TopicProgress
    {
        return TopicProgress::query()->firstOrNew([
            'track' => $track,
            'level' => $level,
            'domain' => $domain,
            'topic' => $topic,
        ]);
    }

    /**
     * @return list<TopicStanding>
     */
    public function standings(Track $track, ?Level $level = null, ?string $domain = null): array
    {
        return TopicProgress::query()
            ->where('track', $track->value)
            ->when($level !== null, fn ($query) => $query->where('level', $level?->value))
            ->when($domain !== null, fn ($query) => $query->where('domain', $domain))
            ->get()
            ->map(fn (TopicProgress $progress): TopicStanding => new TopicStanding(
                $progress->domain,
                $progress->topic,
                $progress->correct_count,
                $progress->wrong_count,
                $progress->average_score,
                $progress->next_review_at?->toImmutable(),
            ))
            ->all();
    }

    /**
     * @return list<PullRequestTopic>
     */
    public function masteredTopics(Track $track, Level $level): array
    {
        return TopicProgress::query()
            ->where('track', $track->value)
            ->where('level', $level->value)
            ->where('mastered', true)
            ->orderBy('domain')
            ->orderBy('topic')
            ->get()
            ->map(fn (TopicProgress $progress): PullRequestTopic => new PullRequestTopic($progress->domain, $progress->topic))
            ->all();
    }

    public function save(TopicProgress $progress): void
    {
        $progress->save();
    }

    /**
     * Saves the progress and records the review in its spaced repetition history.
     */
    public function saveAfterReview(TopicProgress $progress, int $reviewId, bool $passed, bool $wasDue): void
    {
        $progress->save();

        TopicReviewEvent::query()->create([
            'topic_progress_id' => $progress->id,
            'review_id' => $reviewId,
            'passed' => $passed,
            'was_due' => $wasDue,
            'review_step' => $progress->review_step,
            'next_review_at' => $progress->next_review_at,
        ]);
    }
}
