<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\ExerciseAnswerStatus;
use App\Exceptions\InvalidLlmResponseException;
use App\Models\AuthorSubmission;
use App\Repositories\AuthorSubmissionRepository;
use App\UseCases\Git\EvaluateAuthorSubmission;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Judges the author side of a pull request in the queue, with the same retries of the exercise correction. After a
 * failure, sending the solution again evaluates it again.
 */
final class EvaluateAuthorSubmissionJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $backoff = 30;

    public function __construct(public readonly int $submissionId) {}

    public function handle(EvaluateAuthorSubmission $evaluate, AuthorSubmissionRepository $submissions): void
    {
        $submission = $this->waitingSubmission();

        if ($submission === null) {
            return;
        }

        try {
            $evaluate->execute($submission);
        } catch (InvalidLlmResponseException $exception) {
            $submissions->markEvaluationFailed($submission, $exception->getMessage());
        }
    }

    public function failed(Throwable $exception): void
    {
        $submission = $this->waitingSubmission();

        if ($submission !== null) {
            app(AuthorSubmissionRepository::class)->markEvaluationFailed($submission, $exception->getMessage());
        }
    }

    private function waitingSubmission(): ?AuthorSubmission
    {
        $submission = AuthorSubmission::query()->find($this->submissionId);

        return $submission?->status === ExerciseAnswerStatus::Evaluating ? $submission : null;
    }
}
