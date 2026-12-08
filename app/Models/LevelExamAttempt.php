<?php

declare(strict_types=1);

namespace App\Models;

use App\Data\ExamGrade;
use App\Data\PullRequestTopic;
use App\Enums\Level;
use App\Enums\LevelExamStatus;
use App\Enums\Track;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * One attempt at the level exam (spec 8.3 and 9.2).
 *
 * @property int $id
 * @property Track $track
 * @property Level $level
 * @property LevelExamStatus $status
 * @property float|null $core_score
 * @property float|null $adaptive_score
 * @property float|null $total_score
 * @property list<array{domain: string, topic: string}>|null $failed_topics
 * @property Carbon|null $finished_at
 * @property bool $early
 * @property list<int>|null $reinforcement_review_ids
 * @property Carbon $created_at
 * @property-read Collection<int, LevelExamItem> $items
 * @property-read LevelChange|null $levelChange
 */
#[Fillable(['track', 'level', 'status', 'core_score', 'adaptive_score', 'total_score', 'failed_topics', 'finished_at', 'early', 'reinforcement_review_ids'])]
class LevelExamAttempt extends Model
{
    protected function casts(): array
    {
        return [
            'track' => Track::class,
            'level' => Level::class,
            'status' => LevelExamStatus::class,
            'core_score' => 'float',
            'adaptive_score' => 'float',
            'total_score' => 'float',
            'failed_topics' => 'array',
            'finished_at' => 'datetime',
            'early' => 'boolean',
            'reinforcement_review_ids' => 'array',
        ];
    }

    /**
     * @return HasMany<LevelExamItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(LevelExamItem::class)->orderBy('position');
    }

    /**
     * @return HasOne<LevelChange, $this>
     */
    public function levelChange(): HasOne
    {
        return $this->hasOne(LevelChange::class);
    }

    public function isFinished(): bool
    {
        return $this->status !== LevelExamStatus::InProgress;
    }

    public function grade(): ExamGrade
    {
        return new ExamGrade(
            (float) $this->core_score,
            (float) $this->adaptive_score,
            (float) $this->total_score,
            $this->status === LevelExamStatus::Passed,
            array_map(fn (array $topic): PullRequestTopic => new PullRequestTopic($topic['domain'], $topic['topic']), $this->failed_topics ?? []),
        );
    }
}
