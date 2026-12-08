<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ReadingAttemptStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $reading_exercise_id
 * @property string $answer
 * @property bool|null $is_correct
 * @property float|null $score
 * @property string|null $feedback
 * @property int $duration_seconds
 * @property bool $is_warm_up
 * @property ReadingAttemptStatus $status
 * @property string|null $evaluated_by
 * @property string|null $evaluation_error
 * @property-read ReadingExercise $exercise
 */
#[Fillable([
    'reading_exercise_id', 'answer', 'is_correct', 'score', 'feedback', 'duration_seconds', 'is_warm_up',
    'status', 'evaluated_by', 'evaluation_error',
])]
class ReadingAttempt extends Model
{
    protected function casts(): array
    {
        return [
            'is_correct' => 'boolean',
            'score' => 'float',
            'is_warm_up' => 'boolean',
            'status' => ReadingAttemptStatus::class,
        ];
    }

    /**
     * @return BelongsTo<ReadingExercise, $this>
     */
    public function exercise(): BelongsTo
    {
        return $this->belongsTo(ReadingExercise::class, 'reading_exercise_id');
    }
}
