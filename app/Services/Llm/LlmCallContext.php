<?php

declare(strict_types=1);

namespace App\Services\Llm;

use Closure;

/**
 * Knows whether the current LLM call runs inside a queued job: there, a free-tier limit
 * sends the job back to the queue instead of falling back to the local model.
 */
final class LlmCallContext
{
    private bool $insideQueue = false;

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $callback
     * @return TResult
     */
    public function runInsideQueue(Closure $callback): mixed
    {
        $wasInsideQueue = $this->insideQueue;
        $this->insideQueue = true;

        try {
            return $callback();
        } finally {
            $this->insideQueue = $wasInsideQueue;
        }
    }

    public function isInsideQueue(): bool
    {
        return $this->insideQueue;
    }
}
