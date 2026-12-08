<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The deep dive of a dev_3 review (spec 4.1 and 9.2).
 *
 * @property int $id
 * @property int $review_id
 * @property string $text
 * @property float|null $depth_score
 * @property string|null $feedback
 * @property list<string>|null $concepts_covered
 * @property float|null $technical_accuracy
 * @property float|null $trade_offs
 * @property string|null $evaluated_by
 * @property string|null $follow_up_error
 * @property-read Review $review
 * @property-read Collection<int, FollowUpQuestion> $followUpQuestions
 */
#[Fillable(['review_id', 'text', 'depth_score', 'feedback', 'concepts_covered', 'technical_accuracy', 'trade_offs', 'evaluated_by', 'follow_up_error'])]
class DeepDive extends Model
{
    protected function casts(): array
    {
        return [
            'depth_score' => 'float',
            'concepts_covered' => 'array',
            'technical_accuracy' => 'float',
            'trade_offs' => 'float',
        ];
    }

    /**
     * @return BelongsTo<Review, $this>
     */
    public function review(): BelongsTo
    {
        return $this->belongsTo(Review::class);
    }

    /**
     * @return HasMany<FollowUpQuestion, $this>
     */
    public function followUpQuestions(): HasMany
    {
        return $this->hasMany(FollowUpQuestion::class)->orderBy('position');
    }
}
