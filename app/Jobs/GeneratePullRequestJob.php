<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Data\PullRequestTarget;
use App\Exceptions\InvalidGeneratedContentException;
use App\Exceptions\InvalidLlmResponseException;
use App\Jobs\Middleware\RetryWhenLlmRateLimited;
use App\UseCases\PullRequests\GeneratePullRequest;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Generates a pull request on demand (when no ready one is available for training).
 * An invalid generation, or a rejection by the validator, leads to a new try, up to the attempt limit.
 */
final class GeneratePullRequestJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 10;

    public int $backoff = 60;

    public function __construct(
        public readonly PullRequestTarget $target,
        public readonly int $attempt = 1,
    ) {}

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return [app(RetryWhenLlmRateLimited::class)];
    }

    public function handle(GeneratePullRequest $generatePullRequest): void
    {
        try {
            $generatePullRequest->execute($this->target, regenerateOnRejection: true, attempt: $this->attempt);
        } catch (InvalidGeneratedContentException|InvalidLlmResponseException $exception) {
            Log::info('Generated pull request discarded.', ['attempt' => $this->attempt, 'problem' => $exception->getMessage()]);

            if ($this->attempt < (int) config('review.max_generation_attempts')) {
                self::dispatch($this->target, $this->attempt + 1);
            }
        }
    }
}
