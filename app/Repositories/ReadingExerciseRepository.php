<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Data\ExecutedValue;
use App\Data\GeneratedReadingExercise;
use App\Enums\ReadingAttemptStatus;
use App\Enums\ReadingExerciseStatus;
use App\Enums\ReadingExerciseType;
use App\Models\ReadingAttempt;
use App\Models\ReadingExercise;

final class ReadingExerciseRepository
{
    /**
     * The MVP exercise: always "what does the call return?" (rewritten with the exercise types in step 5).
     */
    public function create(GeneratedReadingExercise $exercise, ExecutedValue $expectedValue, int $lineCount): ReadingExercise
    {
        preg_match('/function\s+(\w+)/', $exercise->functionCode, $functionName);

        return ReadingExercise::query()->create([
            'type' => ReadingExerciseType::PredictOutput,
            'construct' => $exercise->construct,
            'stage' => 1,
            'line_count' => $lineCount,
            'function_name' => $functionName[1] ?? 'function',
            'code' => $exercise->functionCode,
            'call_expression' => $exercise->callExpression,
            'question' => 'O que a chamada retorna?',
            'expected_answer' => $expectedValue->export,
            'expected_json' => $expectedValue->json,
            'status' => ReadingExerciseStatus::Ready,
            'generated_by' => $exercise->generatedBy,
        ]);
    }

    public function saveAnswer(ReadingExercise $exercise, string $answer, bool $isCorrect): void
    {
        ReadingAttempt::query()->create([
            'reading_exercise_id' => $exercise->id,
            'answer' => $answer,
            'is_correct' => $isCorrect,
            'duration_seconds' => 0,
            'is_warm_up' => false,
            'status' => ReadingAttemptStatus::Evaluated,
        ]);
    }

    /**
     * @return array{answered: int, correct: int}
     */
    public function scoreSummary(): array
    {
        return [
            'answered' => ReadingAttempt::query()->count(),
            'correct' => ReadingAttempt::query()->where('is_correct', true)->count(),
        ];
    }
}
