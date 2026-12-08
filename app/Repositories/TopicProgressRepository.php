<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Data\TopicStanding;
use App\Enums\Level;
use App\Enums\Track;
use App\Models\TopicProgress;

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

    public function save(TopicProgress $progress): void
    {
        $progress->save();
    }
}
