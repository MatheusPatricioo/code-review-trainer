<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One follow-up question of a deep dive, like a technical interview with a specialist (spec 4.1 and 9.2).
 *
 * @property int $id
 * @property int $deep_dive_id
 * @property int $position
 * @property string $question
 * @property string|null $answer
 * @property Carbon|null $answered_at
 * @property float|null $score
 * @property string|null $feedback
 * @property string $asked_by
 * @property-read DeepDive $deepDive
 */
#[Fillable(['deep_dive_id', 'position', 'question', 'answer', 'answered_at', 'score', 'feedback', 'asked_by'])]
class FollowUpQuestion extends Model
{
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'answered_at' => 'datetime',
            'score' => 'float',
        ];
    }

    /**
     * @return BelongsTo<DeepDive, $this>
     */
    public function deepDive(): BelongsTo
    {
        return $this->belongsTo(DeepDive::class);
    }

    public function isAnswered(): bool
    {
        return $this->answer !== null;
    }
}
