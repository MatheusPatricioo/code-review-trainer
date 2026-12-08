<?php

declare(strict_types=1);

namespace App\Jobs\Middleware;

use App\Exceptions\LlmRateLimitedException;
use App\Services\Llm\LlmCallContext;
use Closure;

/**
 * For jobs that call an LLM: when a free-tier limit is reached, the job goes back to the queue
 * and runs again after the wait, instead of failing or falling back to the local model.
 */
final class RetryWhenLlmRateLimited
{
    public function __construct(private readonly LlmCallContext $callContext) {}

    public function handle(object $job, Closure $next): mixed
    {
        try {
            return $this->callContext->runInsideQueue(fn (): mixed => $next($job));
        } catch (LlmRateLimitedException $exception) {
            $job->release($exception->retryAfterSeconds);

            return null;
        }
    }
}
