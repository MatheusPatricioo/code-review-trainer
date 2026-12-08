<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\ReadingAttemptStatus;
use App\Exceptions\InvalidLlmResponseException;
use App\Models\ReadingAttempt;
use App\Repositories\ReadingExerciseRepository;
use App\UseCases\Reading\EvaluateReadingExplanation;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Grades an explanation in the queue. An unavailable model fails the job so it runs again later;
 * an invalid answer (already retried once) or the last failed try marks the evaluation as failed.
 */
final class EvaluateReadingExplanationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $backoff = 30;

    public function __construct(public readonly int $attemptId) {}

    public function handle(EvaluateReadingExplanation $evaluateExplanation, ReadingExerciseRepository $repository): void
    {
        $attempt = $this->waitingAttempt();

        if ($attempt === null) {
            return;
        }

        try {
            $evaluateExplanation->execute($attempt);
        } catch (InvalidLlmResponseException $exception) {
            $repository->markEvaluationFailed($attempt, $exception->getMessage());
        }
    }

    public function failed(Throwable $exception): void
    {
        $attempt = $this->waitingAttempt();

        if ($attempt !== null) {
            app(ReadingExerciseRepository::class)->markEvaluationFailed($attempt, $exception->getMessage());
        }
    }

    private function waitingAttempt(): ?ReadingAttempt
    {
        $attempt = ReadingAttempt::query()->find($this->attemptId);

        return $attempt?->status === ReadingAttemptStatus::Evaluating ? $attempt : null;
    }
}
