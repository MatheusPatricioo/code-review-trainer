<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ExamPart;
use App\Enums\ReadingExerciseType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One exercise slot of a reading exam.
 *
 * @property int $id
 * @property int $reading_exam_attempt_id
 * @property ExamPart $part
 * @property int $position
 * @property string $construct
 * @property ReadingExerciseType $type
 * @property int $stage
 * @property int|null $reading_exercise_id
 * @property Carbon|null $generation_requested_at
 * @property-read ReadingExamAttempt $attempt
 * @property-read ReadingExercise|null $exercise
 */
#[Fillable(['reading_exam_attempt_id', 'part', 'position', 'construct', 'type', 'stage', 'reading_exercise_id', 'generation_requested_at'])]
class ReadingExamItem extends Model
{
    protected function casts(): array
    {
        return [
            'part' => ExamPart::class,
            'type' => ReadingExerciseType::class,
            'stage' => 'integer',
            'generation_requested_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ReadingExamAttempt, $this>
     */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ReadingExamAttempt::class, 'reading_exam_attempt_id');
    }

    /**
     * @return BelongsTo<ReadingExercise, $this>
     */
    public function exercise(): BelongsTo
    {
        return $this->belongsTo(ReadingExercise::class, 'reading_exercise_id');
    }
}
