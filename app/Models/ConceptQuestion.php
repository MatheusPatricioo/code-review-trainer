<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * The "why" question asked after the review (spec, section 3), with my answer and its score.
 *
 * @property int $id
 * @property int $review_id
 * @property string $question
 * @property string|null $answer
 * @property float|null $score
 * @property string|null $feedback
 * @property Carbon|null $answered_at
 */
#[Fillable(['review_id', 'question', 'answer', 'score', 'feedback', 'answered_at'])]
class ConceptQuestion extends Model
{
    protected function casts(): array
    {
        return [
            'score' => 'float',
            'answered_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Review, $this>
     */
    public function review(): BelongsTo
    {
        return $this->belongsTo(Review::class);
    }
}
