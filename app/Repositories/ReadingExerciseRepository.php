<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Data\ExecutedValue;
use App\Data\GeneratedReadingExercise;
use App\Models\ReadingExercise;
use Illuminate\Support\Carbon;

final class ReadingExerciseRepository
{
    public function create(GeneratedReadingExercise $exercise, ExecutedValue $expectedValue, string $generatedBy): ReadingExercise
    {
        return ReadingExercise::query()->create([
            'construct' => $exercise->construct,
            'function_code' => $exercise->functionCode,
            'call_expression' => $exercise->callExpression,
            'expected_export' => $expectedValue->export,
            'expected_json' => $expectedValue->json,
            'generated_by' => $generatedBy,
        ]);
    }

    public function saveAnswer(ReadingExercise $exercise, string $answer, bool $isCorrect): void
    {
        $exercise->update([
            'user_answer' => $answer,
            'is_correct' => $isCorrect,
            'answered_at' => Carbon::now(),
        ]);
    }

    /**
     * @return array{answered: int, correct: int}
     */
    public function scoreSummary(): array
    {
        $answered = ReadingExercise::query()->whereNotNull('answered_at');

        return [
            'answered' => (clone $answered)->count(),
            'correct' => (clone $answered)->where('is_correct', true)->count(),
        ];
    }
}
