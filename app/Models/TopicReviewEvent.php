<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One evaluated review in the spaced repetition history of a topic (feature 13).
 *
 * @property int $id
 * @property int $topic_progress_id
 * @property int $review_id
 * @property bool $passed
 * @property bool $was_due
 * @property int $review_step
 * @property Carbon|null $next_review_at
 */
#[Fillable(['topic_progress_id', 'review_id', 'passed', 'was_due', 'review_step', 'next_review_at'])]
class TopicReviewEvent extends Model
{
    protected function casts(): array
    {
        return [
            'passed' => 'boolean',
            'was_due' => 'boolean',
            'review_step' => 'integer',
            'next_review_at' => 'datetime',
        ];
    }
}
