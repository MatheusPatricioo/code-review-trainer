<?php

declare(strict_types=1);

namespace App\Models;

use App\Data\ExecutedValue;
use App\Data\ExecutionTrace;
use App\Enums\ReadingExerciseStatus;
use App\Enums\ReadingExerciseType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property ReadingExerciseType $type
 * @property string $construct
 * @property int $stage
 * @property int $line_count
 * @property string $function_name
 * @property string $code
 * @property string|null $call_expression
 * @property string $question
 * @property array<string, mixed>|null $question_details
 * @property string|null $expected_answer
 * @property string|null $expected_json
 * @property string|null $reference_description
 * @property array{steps: list<array{line: int, function: string, depth: int, variables: array<string, string>}>, truncated: bool}|null $execution_trace
 * @property list<array<string, string>>|null $sample_runs
 * @property ReadingExerciseStatus $status
 * @property string|null $rejection_reason
 * @property string $generated_by
 * @property string|null $validated_by
 * @property-read ReadingAttempt|null $attempt
 */
#[Fillable([
    'type', 'construct', 'stage', 'line_count', 'function_name', 'code', 'call_expression', 'question', 'question_details',
    'expected_answer', 'expected_json', 'reference_description', 'execution_trace', 'sample_runs',
    'status', 'rejection_reason', 'generated_by', 'validated_by',
])]
// The right answer and everything that gives it away only reach the screen after I answer.
#[Hidden(['expected_answer', 'expected_json', 'reference_description', 'execution_trace', 'sample_runs'])]
class ReadingExercise extends Model
{
    protected function casts(): array
    {
        return [
            'type' => ReadingExerciseType::class,
            'status' => ReadingExerciseStatus::class,
            'question_details' => 'array',
            'execution_trace' => 'array',
            'sample_runs' => 'array',
        ];
    }

    /**
     * @return HasOne<ReadingAttempt, $this>
     */
    public function attempt(): HasOne
    {
        return $this->hasOne(ReadingAttempt::class);
    }

    /**
     * The lesson exercise that uses this reading exercise, if any (teaching mode).
     *
     * @return HasOne<Exercise, $this>
     */
    public function lessonExercise(): HasOne
    {
        return $this->hasOne(Exercise::class);
    }

    /**
     * The reading exam slot that took this exercise, if any.
     *
     * @return HasOne<ReadingExamItem, $this>
     */
    public function readingExamItem(): HasOne
    {
        return $this->hasOne(ReadingExamItem::class);
    }

    public function isAnswered(): bool
    {
        return $this->attempt()->exists();
    }

    public function executionTrace(): ?ExecutionTrace
    {
        return $this->execution_trace === null ? null : ExecutionTrace::fromArray($this->execution_trace);
    }

    public function expectedValue(): ExecutedValue
    {
        return new ExecutedValue((string) $this->expected_answer, (string) $this->expected_json);
    }
}
