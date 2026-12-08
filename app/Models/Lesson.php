<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LessonStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $review_id
 * @property string $track
 * @property string $level
 * @property string $domain
 * @property string $topic
 * @property int $difficulty
 * @property LessonStatus $status
 * @property int $round
 * @property string|null $explanation
 * @property string|null $reinforcement
 * @property int|null $final_pull_request_id
 * @property Carbon|null $mastered_at
 * @property string|null $preparation_error
 * @property-read Review $originReview
 * @property-read PullRequest|null $finalPullRequest
 */
#[Fillable([
    'review_id', 'track', 'level', 'domain', 'topic', 'difficulty', 'status', 'round',
    'explanation', 'reinforcement', 'final_pull_request_id', 'mastered_at', 'preparation_error',
])]
class Lesson extends Model
{
    protected $attributes = [
        'round' => 1,
    ];

    protected function casts(): array
    {
        return [
            'status' => LessonStatus::class,
            'difficulty' => 'integer',
            'round' => 'integer',
            'mastered_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Review, $this>
     */
    public function originReview(): BelongsTo
    {
        return $this->belongsTo(Review::class, 'review_id');
    }

    /**
     * @return BelongsTo<PullRequest, $this>
     */
    public function finalPullRequest(): BelongsTo
    {
        return $this->belongsTo(PullRequest::class, 'final_pull_request_id');
    }

    /**
     * @return HasMany<Exercise, $this>
     */
    public function exercises(): HasMany
    {
        return $this->hasMany(Exercise::class)->orderBy('round')->orderBy('position');
    }

    /**
     * @return HasMany<MistakeSummary, $this>
     */
    public function mistakeSummaries(): HasMany
    {
        return $this->hasMany(MistakeSummary::class)->orderBy('round');
    }
}
