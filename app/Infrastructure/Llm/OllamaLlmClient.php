<?php

declare(strict_types=1);

namespace App\Infrastructure\Llm;

use App\Contracts\LlmClient;
use App\Data\LlmModel;
use App\Data\LlmRequest;
use App\Data\LlmResponse;
use App\Exceptions\LlmRequestFailedException;
use App\Services\Llm\LlmModelResolver;
use Illuminate\Http\Client\HttpClientException;
use Prism\Prism\Exceptions\PrismException;
use Prism\Prism\Prism;

/**
 * The local model (Ollama), zero cost. Runs local tasks and is the fallback when a remote provider fails.
 * The URL comes from Prism's config (OLLAMA_URL).
 */
final class OllamaLlmClient implements LlmClient
{
    public function __construct(
        private readonly Prism $prism,
        private readonly LlmModelResolver $modelResolver,
        private readonly int $timeoutSeconds,
    ) {}

    public function send(LlmRequest $request): LlmResponse
    {
        return $this->sendWith($request, $this->modelResolver->localFor($request->task));
    }

    /**
     * Sends to a given local model, skipping the task routing (used to check the provider directly).
     */
    public function sendWith(LlmRequest $request, LlmModel $model): LlmResponse
    {
        try {
            $text = $this->prism->text()
                ->using($model->provider, $model->model)
                ->withSystemPrompt($request->systemPrompt)
                ->withPrompt($request->userPrompt)
                ->withClientOptions(['timeout' => $this->timeoutSeconds])
                ->asText()
                ->text;
        } catch (PrismException|HttpClientException $exception) {
            throw LlmRequestFailedException::for($request->task, $model, $exception);
        }

        return new LlmResponse($text, $model->provider, $model->model);
    }
}
