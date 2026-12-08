<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\PullRequestStatus;
use App\Jobs\Middleware\RetryWhenLlmRateLimited;
use App\Models\PullRequest;
use App\UseCases\PullRequests\ValidateAnswerKey;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Validates a generated pull request. When it was generated on demand and gets rejected,
 * another pull request of the same kind is generated, up to the attempt limit.
 * If the validator is unavailable, the job fails and runs again later: the pull request stays "validating".
 */
final class ValidateAnswerKeyJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 10;

    public int $backoff = 60;

    public function __construct(
        public readonly int $pullRequestId,
        public readonly int $attempt,
        public readonly bool $regenerateOnRejection,
    ) {}

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return [app(RetryWhenLlmRateLimited::class)];
    }

    public function handle(ValidateAnswerKey $validateAnswerKey): void
    {
        $pullRequest = PullRequest::query()->find($this->pullRequestId);

        if ($pullRequest === null || $pullRequest->status !== PullRequestStatus::Validating) {
            return;
        }

        $result = $validateAnswerKey->execute($pullRequest);

        if ($result->accepted) {
            return;
        }

        Log::info('Generated pull request rejected by the validator.', [
            'pull_request_id' => $pullRequest->id,
            'attempt' => $this->attempt,
            'problems' => $result->problems,
        ]);

        if ($this->regenerateOnRejection && $this->attempt < (int) config('review.max_generation_attempts')) {
            GeneratePullRequestJob::dispatch($pullRequest->target(), $this->attempt + 1);
        }
    }
}
