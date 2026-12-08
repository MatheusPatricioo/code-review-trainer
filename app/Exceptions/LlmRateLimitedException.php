<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Data\LlmModel;
use App\Enums\LlmTask;

/**
 * A free-tier limit was reached (the provider answered 429, or the limit in config/llm.php was hit).
 * Inside a job it sends the job back to the queue; outside a queue it falls back like any other failure.
 */
final class LlmRateLimitedException extends LlmRequestFailedException
{
    public int $retryAfterSeconds = 60;

    public static function limitReached(LlmTask $task, LlmModel $model, int $retryAfterSeconds, string $reason): self
    {
        $exception = new self(sprintf(
            'The LLM request for task "%s" hit the free-tier limit of %s / %s (%s). Try again in %d seconds.',
            $task->value,
            $model->provider,
            $model->model,
            $reason,
            $retryAfterSeconds,
        ));
        $exception->retryAfterSeconds = max(1, $retryAfterSeconds);

        return $exception;
    }
}
