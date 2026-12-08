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
use Prism\Prism\Exceptions\PrismProviderOverloadedException;
use Prism\Prism\Exceptions\PrismRateLimitedException;
use Prism\Prism\Prism;

/**
 * One client for every remote provider supported by Prism; the provider comes from config/llm.php
 * and its API key from Prism's config. A provider without a key fails before any request is sent.
 * Free tiers often answer "overloaded" or "rate limited, retry in a few seconds": those get one more try.
 */
final class RemoteLlmClient implements LlmClient
{
    private const int OVERLOADED_RETRY_DELAY_SECONDS = 3;

    /**
     * @param  array<string, string|null>  $apiKeys  API key of each provider, by provider name.
     */
    public function __construct(
        private readonly Prism $prism,
        private readonly LlmModelResolver $modelResolver,
        private readonly array $apiKeys,
        private readonly int $timeoutSeconds,
        private readonly int $maxRateLimitWaitSeconds,
    ) {}

    public function send(LlmRequest $request): LlmResponse
    {
        $model = $this->modelResolver->resolve($request->task);

        if (empty($this->apiKeys[$model->provider])) {
            throw LlmRequestFailedException::missingApiKey($request->task, $model);
        }

        try {
            $text = $this->generate($request, $model);
        } catch (PrismException|HttpClientException $exception) {
            $retryDelay = $this->retryDelayFor($exception);

            if ($retryDelay === null) {
                throw LlmRequestFailedException::for($request->task, $model, $exception);
            }

            sleep($retryDelay);
            $text = $this->generateOrFail($request, $model);
        }

        return new LlmResponse($text, $model->provider, $model->model);
    }

    /**
     * Seconds to wait before the one extra try, or null when trying again would not help.
     */
    private function retryDelayFor(PrismException|HttpClientException $exception): ?int
    {
        if ($exception instanceof PrismProviderOverloadedException) {
            return self::OVERLOADED_RETRY_DELAY_SECONDS;
        }

        if ($exception instanceof PrismRateLimitedException) {
            $retryAfter = max(1, (int) $exception->retryAfter);

            return $retryAfter <= $this->maxRateLimitWaitSeconds ? $retryAfter : null;
        }

        return null;
    }

    private function generateOrFail(LlmRequest $request, LlmModel $model): string
    {
        try {
            return $this->generate($request, $model);
        } catch (PrismException|HttpClientException $exception) {
            throw LlmRequestFailedException::for($request->task, $model, $exception);
        }
    }

    private function generate(LlmRequest $request, LlmModel $model): string
    {
        return $this->prism->text()
            ->using($model->provider, $model->model)
            ->withSystemPrompt($request->systemPrompt)
            ->withPrompt($request->userPrompt)
            ->withClientOptions(['timeout' => $this->timeoutSeconds])
            ->asText()
            ->text;
    }
}
