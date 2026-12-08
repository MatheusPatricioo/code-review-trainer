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
 * @property list<string>|null $explanation
 * @property list<string>|null $reinforcement
 * @property int|null $explained_round
 * @property int|null $final_pull_request_round
 * @property int|null $final_pull_request_id
 * @property Carbon|null $mastered_at
 * @property string|null $preparation_error
 * @property-read Review $originReview
 * @property-read PullRequest|null $finalPullRequest
 */
#[Fillable([
    'review_id', 'track', 'level', 'domain', 'topic', 'difficulty', 'status', 'round',
    'explanation', 'reinforcement', 'final_pull_request_id', 'mastered_at', 'preparation_error', 'explained_round', 'final_pull_request_round',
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
            'explanation' => 'array',
            'reinforcement' => 'array',
            'explained_round' => 'integer',
            'final_pull_request_round' => 'integer',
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

    /**
     * The explanation of the concept, as chat messages (spec, section 7, item 3).
     *
     * @return list<string>
     */
    public function explanationMessages(): array
    {
        return $this->explanation ?? [];
    }

    /**
     * The reinforcement of the latest round after the first, as chat messages.
     *
     * @return list<string>
     */
    public function reinforcementMessages(): array
    {
        return $this->reinforcement ?? [];
    }

    public function isCurrentRoundExplained(): bool
    {
        return $this->explained_round === $this->round;
    }

    /**
     * The final pull request of the current round, if it was already assigned.
     */
    public function currentFinalPullRequest(): ?PullRequest
    {
        return $this->final_pull_request_round === $this->round ? $this->finalPullRequest : null;
    }
}
