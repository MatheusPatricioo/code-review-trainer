<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Data\RealBugClassification;
use App\Data\RealBugListEntry;
use App\Models\RealBugSource;

final class RealBugSourceRepository
{
    public function existsForUrl(string $url): bool
    {
        return RealBugSource::query()->where('url', $url)->exists();
    }

    public function create(RealBugListEntry $entry, string $content, RealBugClassification $classification): RealBugSource
    {
        return RealBugSource::query()->create([
            'url' => $entry->url,
            'project' => $entry->project,
            'license' => $entry->license,
            'content' => $content,
            'pattern_summary' => $classification->patternSummary,
            'domain' => $classification->domain,
            'topic' => $classification->topic,
        ]);
    }

    /**
     * The least used source of the topic, so every real bug gets its turn.
     */
    public function leastUsedFor(string $domain, string $topic): ?RealBugSource
    {
        return RealBugSource::query()->where('domain', $domain)->where('topic', $topic)->orderBy('times_used')->orderBy('id')->first();
    }

    public function markUsed(RealBugSource $source): void
    {
        $source->increment('times_used');
    }
}
