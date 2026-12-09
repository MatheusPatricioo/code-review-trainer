<?php

declare(strict_types=1);

namespace App\Http\Presenters\Teaching;

use App\Data\ExerciseCheckResult;
use App\Enums\ExerciseType;
use App\Models\Exercise;

/**
 * The props of a lesson exercise. The hidden tests never go to the page; the solution only once the exercise is over.
 */
final class ExercisePresenter
{
    /**
     * @param  string|null  $checkedAnswer  the code I just sent to "Rodar checagem", kept in the editor
     * @return array<string, mixed>
     */
    public function present(Exercise $exercise, ?ExerciseCheckResult $checkResult, ?string $checkedAnswer): array
    {
        $lesson = $exercise->lesson;
        $isWriteTest = $exercise->type === ExerciseType::WriteTest;
        $over = $exercise->isOver();
        $failedOutput = is_array($exercise->check_result) ? (string) ($exercise->check_result['output'] ?? '') : '';

        return [
            'lesson' => ['domain' => $lesson->domain, 'topic' => $lesson->topic],
            'exercise' => [
                'position' => $exercise->position,
                'perRound' => (int) config('teaching.exercises_per_round'),
                'difficulty' => $exercise->difficulty,
                'attempts' => $exercise->attempts,
                'maxAttempts' => (int) config('teaching.max_attempts'),
                'attemptsLeft' => $exercise->attemptsLeft(),
                'kind' => match (true) {
                    $isWriteTest => 'write_test',
                    $exercise->type->isCode() => 'code',
                    default => 'text',
                },
                'statement' => $exercise->statement,
                'readingCode' => $exercise->type === ExerciseType::Reading ? $exercise->readingExercise?->code : null,
                'callExpression' => $exercise->type === ExerciseType::Reading ? $exercise->readingExercise?->call_expression : null,
                // Write a test: the buggy code is shown apart and the editor starts empty.
                'buggyCode' => $isWriteTest ? $exercise->starting_code : null,
                'draft' => $checkedAnswer ?? $exercise->answer ?? ($exercise->type->isCode() && ! $isWriteTest ? (string) $exercise->starting_code : ''),
                'answerStatus' => $exercise->answer_status?->value,
                'isCorrect' => $exercise->is_correct,
                'feedback' => $exercise->feedback,
                'evaluationError' => $exercise->evaluation_error,
                'failureOutput' => $exercise->is_correct === false && $failedOutput !== '' ? $failedOutput : null,
                'over' => $over,
            ],
            'checkResult' => $checkResult === null || $over ? null : [
                'passed' => $checkResult->passed(),
                'syntaxOk' => $checkResult->syntaxOk,
                'message' => $checkResult->message,
                'output' => $checkResult->output,
            ],
            'solution' => $over ? $this->solution($exercise) : null,
            'urls' => [
                'lesson' => route('lessons.show', $lesson),
                'check' => route('exercises.check', $exercise),
                'answer' => route('exercises.answer', $exercise),
                'evaluateAgain' => route('exercises.evaluate-again', $exercise),
            ],
        ];
    }

    /**
     * @return array{expectedAnswer: string|null, text: string|null, code: string|null, fixedCode: string|null}
     */
    private function solution(Exercise $exercise): array
    {
        return [
            'expectedAnswer' => $exercise->type === ExerciseType::Reading ? $exercise->readingExercise?->expected_answer : null,
            'text' => $exercise->type === ExerciseType::Concept ? $exercise->solution : null,
            'code' => $exercise->type->isCode() ? $exercise->solution : null,
            'fixedCode' => $exercise->type === ExerciseType::WriteTest ? $exercise->fixed_code : null,
        ];
    }
}
