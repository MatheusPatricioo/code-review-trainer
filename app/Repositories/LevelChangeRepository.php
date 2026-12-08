<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\DemotionReason;
use App\Enums\Level;
use App\Enums\LevelChangeReason;
use App\Enums\Track;
use App\Models\LevelChange;
use App\Models\LevelExamAttempt;
use App\Models\Review;

final class LevelChangeRepository
{
    /**
     * @param  array<string, mixed>  $summary
     */
    public function create(Track $track, Level $from, Level $to, LevelChangeReason $reason, array $summary, ?DemotionReason $demotionReason = null, ?Review $review = null, ?LevelExamAttempt $levelExamAttempt = null): LevelChange
    {
        return LevelChange::query()->create([
            'track' => $track,
            'from_level' => $from,
            'to_level' => $to,
            'reason' => $reason,
            'demotion_reason' => $demotionReason,
            'review_id' => $review?->id,
            'level_exam_attempt_id' => $levelExamAttempt?->id,
            'summary' => $summary,
        ]);
    }

    /**
     * @return list<LevelChange>
     */
    public function latest(Track $track, int $limit): array
    {
        return LevelChange::query()->where('track', $track->value)->latest('id')->limit($limit)->get()->all();
    }

    public function existsFor(LevelExamAttempt $attempt): bool
    {
        return LevelChange::query()->where('level_exam_attempt_id', $attempt->id)->exists();
    }

    public function causedBy(Review $review): ?LevelChange
    {
        return LevelChange::query()->where('review_id', $review->id)->latest('id')->first();
    }

    public function latestPlacement(Track $track): ?LevelChange
    {
        return LevelChange::query()->where('track', $track->value)->where('reason', LevelChangeReason::Placement)->latest('id')->first();
    }
}
