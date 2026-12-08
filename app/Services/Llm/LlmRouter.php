<?php

declare(strict_types=1);

namespace App\Services\Llm;

use App\Contracts\LlmClient;
use App\Data\LlmRequest;
use App\Data\LlmResponse;
use App\Exceptions\LlmRateLimitedException;
use App\Exceptions\LlmRequestFailedException;
use Illuminate\Support\Facades\Log;

/**
 * Sends each task to the provider configured for it (spec section 9.1).
 * When a remote provider fails, the local model answers instead and the response says so;
 * validation and audit never fall back: they fail and wait for their own provider.
 * Inside a queued job, a free-tier limit is passed on so the job goes back to the queue.
 */
final class LlmRouter implements LlmClient
{
    public function __construct(
        private readonly LlmModelResolver $modelResolver,
        private readonly LlmClient $remoteClient,
        private readonly LlmClient $localClient,
        private readonly LlmCallContext $callContext,
    ) {}

    public function send(LlmRequest $request): LlmResponse
    {
        $model = $this->modelResolver->resolve($request->task);

        if ($this->modelResolver->isLocal($model)) {
            return $this->localClient->send($request);
        }

        try {
            return $this->remoteClient->send($request);
        } catch (LlmRequestFailedException $exception) {
            if (! $request->task->allowsFallback() || $this->waitsInTheQueue($exception)) {
                throw $exception;
            }

            Log::warning('Remote LLM failed; falling back to the local model.', [
                'task' => $request->task->value,
                'problem' => $exception->getMessage(),
            ]);

            $localResponse = $this->localClient->send($request);

            return new LlmResponse($localResponse->content, $localResponse->provider, $localResponse->model, usedFallback: true);
        }
    }

    private function waitsInTheQueue(LlmRequestFailedException $exception): bool
    {
        return $exception instanceof LlmRateLimitedException && $this->callContext->isInsideQueue();
    }
}
