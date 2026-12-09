<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\ConceptAnswerStatus;
use App\Exceptions\InvalidLlmResponseException;
use App\Jobs\Middleware\RetryWhenLlmRateLimited;
use App\Models\ConceptAnswer;
use App\Repositories\ConceptChallengeRepository;
use App\UseCases\Challenges\EvaluateConceptAnswer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Evaluates a concept challenge answer in the queue. An unavailable model fails the job so it runs again; an invalid
 * answer or the last failed try keeps the error, and the page offers to try again.
 */
final class EvaluateConceptAnswerJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $backoff = 30;

    public function __construct(public readonly int $conceptAnswerId) {}

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return [app(RetryWhenLlmRateLimited::class)];
    }

    public function handle(EvaluateConceptAnswer $evaluate, ConceptChallengeRepository $challenges): void
    {
        $answer = $this->answerBeingEvaluated();

        if ($answer === null) {
            return;
        }

        try {
            $evaluate->execute($answer);
        } catch (InvalidLlmResponseException $exception) {
            $challenges->markEvaluationFailed($answer, $exception->getMessage());
        }
    }

    public function failed(Throwable $exception): void
    {
        $answer = $this->answerBeingEvaluated();

        if ($answer !== null) {
            app(ConceptChallengeRepository::class)->markEvaluationFailed($answer, $exception->getMessage());
        }
    }

    private function answerBeingEvaluated(): ?ConceptAnswer
    {
        return ConceptAnswer::query()->whereKey($this->conceptAnswerId)->where('status', ConceptAnswerStatus::Evaluating->value)->first();
    }
}
