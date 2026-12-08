<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Exceptions\InvalidLlmResponseException;
use App\Jobs\Middleware\RetryWhenLlmRateLimited;
use App\Models\PullRequest;
use App\UseCases\Audit\AuditAnswerKey;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Audits one answer key in the queue. An invalid answer (already retried once) is logged and creates no audit.
 */
final class AuditAnswerKeyJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $backoff = 60;

    public function __construct(public readonly int $pullRequestId) {}

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return [app(RetryWhenLlmRateLimited::class)];
    }

    public function handle(AuditAnswerKey $auditAnswerKey): void
    {
        $pullRequest = PullRequest::query()->find($this->pullRequestId);

        if ($pullRequest === null) {
            return;
        }

        try {
            $auditAnswerKey->execute($pullRequest);
        } catch (InvalidLlmResponseException $exception) {
            Log::warning('The answer key audit got an invalid answer.', ['pull_request_id' => $this->pullRequestId, 'problem' => $exception->getMessage()]);
        }
    }
}
