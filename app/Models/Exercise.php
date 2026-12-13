<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ExerciseAnswerStatus;
use App\Enums\ExerciseFormat;
use App\Enums\ExerciseStatus;
use App\Enums\ExerciseType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A teaching exercise (spec, section 7, item 4), one of the round of a lesson.
 *
 * @property int $id
 * @property int $lesson_id
 * @property int $round
 * @property int $position
 * @property ExerciseType $type
 * @property int $difficulty
 * @property string $statement
 * @property string|null $starting_code
 * @property string|null $hidden_tests
 * @property string|null $solution
 * @property string|null $fixed_code
 * @property int|null $reading_exercise_id
 * @property ExerciseStatus $status
 * @property string|null $rejection_reason
 * @property string $generated_by
 * @property string|null $validated_by
 * @property string|null $answer
 * @property array<string, mixed>|null $check_result
 * @property bool|null $is_correct
 * @property int $attempts
 * @property string|null $feedback
 * @property ExerciseAnswerStatus|null $answer_status
 * @property string|null $evaluated_by
 * @property string|null $evaluation_error
 * @property list<string>|null $parsons_blocks the solution in blocks, in order, without "<?php"
 * @property list<array{code: string, replaces: int}>|null $parsons_distractors
 * @property list<int>|null $gap_lines key lines of the solution left blank in the gaps format, from 1
 * @property string|null $skeleton_code the solution with only the signatures and the structure
 * @property string|null $hint
 * @property ExerciseFormat|null $format
 * @property string|null $format_reason
 * @property bool $easier_format_offered
 * @property int $help_step
 * @property int $help_xp_spent
 * @property string|null $git_branch the base branch in the training repository, when answered with a pull request
 * @property-read AuthorSubmission|null $authorSubmission
 * @property-read Lesson $lesson
 * @property-read ReadingExercise|null $readingExercise
 */
#[Fillable([
    'lesson_id', 'round', 'position', 'type', 'difficulty', 'statement', 'starting_code', 'hidden_tests', 'solution', 'fixed_code',
    'reading_exercise_id', 'status', 'rejection_reason', 'generated_by', 'validated_by',
    'answer', 'check_result', 'is_correct', 'attempts', 'feedback', 'answer_status', 'evaluated_by', 'evaluation_error',
    'parsons_blocks', 'parsons_distractors', 'gap_lines', 'skeleton_code', 'hint', 'format', 'format_reason', 'easier_format_offered', 'help_step', 'help_xp_spent', 'git_branch',
])]
// The hidden tests and the solution only reach the screen when the exercise is over.
#[Hidden(['hidden_tests', 'solution', 'fixed_code'])]
class Exercise extends Model
{
    protected $attributes = [
        'attempts' => 0,
    ];

    protected function casts(): array
    {
        return [
            'type' => ExerciseType::class,
            'status' => ExerciseStatus::class,
            'answer_status' => ExerciseAnswerStatus::class,
            'check_result' => 'array',
            'is_correct' => 'boolean',
            'attempts' => 'integer',
            'round' => 'integer',
            'position' => 'integer',
            'difficulty' => 'integer',
            'format' => ExerciseFormat::class,
            'parsons_blocks' => 'array',
            'parsons_distractors' => 'array',
            'gap_lines' => 'array',
            'easier_format_offered' => 'boolean',
            'help_step' => 'integer',
            'help_xp_spent' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Lesson, $this>
     */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    /**
     * @return BelongsTo<ReadingExercise, $this>
     */
    public function readingExercise(): BelongsTo
    {
        return $this->belongsTo(ReadingExercise::class);
    }

    /**
     * @return HasOne<AuthorSubmission, $this>
     */
    public function authorSubmission(): HasOne
    {
        return $this->hasOne(AuthorSubmission::class);
    }

    /**
     * Spec 3.2.1: a code exercise goes to the training repository before the first attempt; one already started in the
     * editor ends there.
     */
    public function canMoveToGit(): bool
    {
        return $this->type->isCode() && $this->attempts === 0;
    }

    /**
     * Right, out of attempts (the solution is then shown) or, for a reading exercise, answered once.
     */
    public function isOver(): bool
    {
        if ($this->is_correct === true) {
            return true;
        }

        if ($this->type === ExerciseType::Reading) {
            return $this->attempts > 0;
        }

        // Blocks have no limit of attempts: they end when right or when the answer key is opened (feature 12).
        if ($this->format === ExerciseFormat::Blocks) {
            return $this->is_correct === false && $this->help_step >= 3;
        }

        return $this->attempts >= (int) config('teaching.max_attempts');
    }

    /**
     * Null when there is no limit (blocks).
     */
    public function attemptsLeft(): ?int
    {
        return $this->format === ExerciseFormat::Blocks ? null : max(0, (int) config('teaching.max_attempts') - $this->attempts);
    }
}
