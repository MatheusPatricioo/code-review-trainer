<?php

declare(strict_types=1);

namespace App\Repositories;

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
        $summary->reviews()->attach(array_map(fn (Review $review): int => $review->id, $reviews));

        return $summary;
    }
}
