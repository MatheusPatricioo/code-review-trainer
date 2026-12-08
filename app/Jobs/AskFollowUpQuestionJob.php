<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Exceptions\InvalidLlmResponseException;
use App\Jobs\Middleware\RetryWhenLlmRateLimited;
use App\Models\DeepDive;
use App\Repositories\DeepDiveRepository;
use App\UseCases\Reviews\AskFollowUpQuestion;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Asks the next follow-up question in the queue. An invalid answer (already retried once) or the last failed try keeps
 * the error on the deep dive, and the page offers to ask again.
 */
final class AskFollowUpQuestionJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $backoff = 60;

    public function __construct(public readonly int $deepDiveId) {}

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return [app(RetryWhenLlmRateLimited::class)];
    }

    public function handle(AskFollowUpQuestion $askFollowUpQuestion, DeepDiveRepository $deepDives): void
    {
        $deepDive = DeepDive::query()->find($this->deepDiveId);

        if ($deepDive === null) {
            return;
        }

        try {
            $askFollowUpQuestion->execute($deepDive);
        } catch (InvalidLlmResponseException $exception) {
            $deepDives->markQuestionFailed($deepDive, $exception->getMessage());
        }
    }

    public function failed(Throwable $exception): void
    {
        $deepDive = DeepDive::query()->find($this->deepDiveId);

        if ($deepDive !== null) {
            app(DeepDiveRepository::class)->markQuestionFailed($deepDive, $exception->getMessage());
        }
    }
}
