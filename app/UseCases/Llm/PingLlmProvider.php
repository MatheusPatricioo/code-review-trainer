<?php

declare(strict_types=1);

namespace App\UseCases\Llm;

use App\Data\LlmRequest;
use App\Data\LlmResponse;
use App\Enums\LlmTask;
use App\Infrastructure\Llm\OllamaLlmClient;
use App\Infrastructure\Llm\RemoteLlmClient;
use App\Services\Llm\LlmModelResolver;

/**
 * Sends a short question straight to one provider's default model, with no routing and no fallback,
 * to check that the provider, its key and its model work.
 */
final class PingLlmProvider
{
    private const string SYSTEM_PROMPT = 'You are a health check. Answer in one short sentence.';

    private const string QUESTION = 'Reply with "pong" and the name of the model you are.';

    public function __construct(
        private readonly LlmModelResolver $modelResolver,
        private readonly RemoteLlmClient $remoteClient,
        private readonly OllamaLlmClient $localClient,
    ) {}

    public function execute(string $provider): LlmResponse
    {
        $model = $this->modelResolver->defaultModelOf($provider);
        $request = new LlmRequest(LlmTask::Ping, self::SYSTEM_PROMPT, self::QUESTION, expectsJson: false);

        if ($this->modelResolver->isLocal($model)) {
            return $this->localClient->sendWith($request, $model);
        }

        return $this->remoteClient->sendWith($request, $model);
    }
}
