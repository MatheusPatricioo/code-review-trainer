<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\Track;
use App\Data\MistakeSummaryFilter;
use App\Data\PullRequestTopic;
use App\Models\Lesson;
use App\Models\MistakeSummary;
use App\Models\Review;

final class MistakeSummaryRepository
{
    public function forRound(Lesson $lesson, int $round): ?MistakeSummary
    {
        return $lesson->mistakeSummaries()->where('round', $round)->first();
    }

    /**
     * @param  array{what_went_wrong: list<string>, why_it_matters: string, what_to_know: list<string>, how_to_recognize: list<string>, misread_code: bool}  $content
     * @param  list<Review>  $reviews
     */
    public function createForLesson(Lesson $lesson, array $content, array $reviews, string $generatedBy): MistakeSummary
    {
        $summary = MistakeSummary::query()->create([
            ...$content,
            'lesson_id' => $lesson->id,
            'round' => $lesson->round,
            'domain' => $lesson->domain,
            'topic' => $lesson->topic,
            'generated_by' => $generatedBy,
        ]);
        $summary->reviews()->attach(array_values(array_unique(array_map(fn (Review $review): int => $review->id, $reviews))));

        return $summary;
    }

    /**
     * The topics of the summaries not overcome yet, newest first, for the adaptive part of the level exam.
     *
     * @return list<PullRequestTopic>
     */
    public function openTopics(Track $track): array
    {
        return MistakeSummary::query()
            ->where('overcome', false)
            ->whereIn('domain', $track->domains())
            ->whereNotNull('topic')
            ->latest('id')
            ->get()
            ->map(fn (MistakeSummary $summary): PullRequestTopic => new PullRequestTopic((string) $summary->domain, (string) $summary->topic))
            ->all();
    }

    /**
     * The latest consolidated summary not overcome yet, for the demotion page.
     */
    public function latestOpenConsolidated(): ?MistakeSummary
    {
        return MistakeSummary::query()->where('consolidated', true)->where('overcome', false)->latest('id')->first();
    }

    /**
     * @param  list<int>  $reviewIds
     */
    public function anyIsInAConsolidatedSummary(array $reviewIds): bool
    {
        return MistakeSummary::query()
            ->where('consolidated', true)
            ->whereHas('reviews', fn ($query) => $query->whereIn('reviews.id', $reviewIds))
            ->exists();
    }

    /**
     * @param  array{what_went_wrong: list<string>, why_it_matters: string, what_to_know: list<string>, how_to_recognize: list<string>, exercise_plan: list<string>}  $content
     * @param  list<Review>  $reviews
     */
    public function createConsolidated(array $content, array $reviews, ?string $domain, ?string $topic, string $generatedBy): MistakeSummary
    {
        $summary = MistakeSummary::query()->create([
            ...$content,
            'domain' => $domain,
            'topic' => $topic,
            'consolidated' => true,
            'generated_by' => $generatedBy,
        ]);
        $summary->reviews()->attach(array_values(array_unique(array_map(fn (Review $review): int => $review->id, $reviews))));

        return $summary;
    }

    /**
     * "Meus erros": every summary that matches the filter, newest first.
     *
     * @return list<MistakeSummary>
     */
    public function matching(MistakeSummaryFilter $filter): array
    {
        return MistakeSummary::query()
            ->when($filter->domain !== null, fn ($query) => $query->where('domain', $filter->domain))
            ->when($filter->topic !== null, fn ($query) => $query->where('topic', $filter->topic))
            ->when($filter->overcome !== null, fn ($query) => $query->where('overcome', $filter->overcome))
            ->latest('id')
            ->get()
            ->all();
    }

    /**
     * @return list<string>
     */
    public function domains(): array
    {
        return MistakeSummary::query()->whereNotNull('domain')->distinct()->orderBy('domain')->pluck('domain')->all();
    }

    /**
     * @return list<string>
     */
    public function topics(): array
    {
        return MistakeSummary::query()->whereNotNull('topic')->distinct()->orderBy('topic')->pluck('topic')->all();
    }

    /**
     * The latest summaries of these domains, for the skill area details of the profile.
     *
     * @param  list<string>  $domains
     * @return list<MistakeSummary>
     */
    public function latestOfDomains(array $domains, int $limit): array
    {
        if ($domains === []) {
            return [];
        }

        return MistakeSummary::query()->whereIn('domain', $domains)->latest('id')->limit($limit)->get()->all();
    }
}
