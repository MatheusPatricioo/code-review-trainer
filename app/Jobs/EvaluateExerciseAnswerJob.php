<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\ExerciseAnswerStatus;
use App\Exceptions\InvalidLlmResponseException;
use App\Models\Exercise;
use App\Repositories\ExerciseRepository;
use App\UseCases\Teaching\EvaluateExerciseAnswer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Corrects an exercise answer in the queue. An unavailable model fails the job so it runs again later;
 * an invalid answer (already retried once) or the last failed try marks the correction as failed.
 */
final class EvaluateExerciseAnswerJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $backoff = 30;

    public function __construct(public readonly int $exerciseId) {}

    public function handle(EvaluateExerciseAnswer $evaluate, ExerciseRepository $exercises): void
    {
        $exercise = $this->waitingExercise();

        if ($exercise === null) {
            return;
        }

        try {
            $evaluate->execute($exercise);
        } catch (InvalidLlmResponseException $exception) {
            $exercises->markEvaluationFailed($exercise, $exception->getMessage());
        }
    }

    public function failed(Throwable $exception): void
    {
        $exercise = $this->waitingExercise();

        if ($exercise !== null) {
            app(ExerciseRepository::class)->markEvaluationFailed($exercise, $exception->getMessage());
        }
    }

    private function waitingExercise(): ?Exercise
    {
        $exercise = Exercise::query()->find($this->exerciseId);

        return $exercise?->answer_status === ExerciseAnswerStatus::Evaluating ? $exercise : null;
    }
}
