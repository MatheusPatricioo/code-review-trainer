<?php

declare(strict_types=1);

namespace App\Repositories;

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

    public function save(TopicProgress $progress): void
    {
        $progress->save();
    }
}
