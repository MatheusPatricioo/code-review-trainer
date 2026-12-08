<?php

declare(strict_types=1);

namespace App\Infrastructure\Llm;

use App\Contracts\LlmClient;
use App\Data\LlmModel;
use App\Data\LlmRequest;
use App\Data\LlmResponse;
use App\Exceptions\LlmRateLimitedException;
use App\Exceptions\LlmRequestFailedException;
use App\Services\Llm\LlmModelResolver;
use App\Services\Llm\ProviderRateLimiter;
use Illuminate\Http\Client\HttpClientException;
use Prism\Prism\Exceptions\PrismException;
use Prism\Prism\Exceptions\PrismProviderOverloadedException;
use Prism\Prism\Exceptions\PrismRateLimitedException;
use Prism\Prism\Prism;

/**
 * One client for every remote provider supported by Prism; the provider comes from config/llm.php
 * and its API key from Prism's config. A provider without a key fails before any request is sent,
 * and so does a call beyond the free-tier limits of config/llm.php.
 * Free tiers often answer "overloaded" or "rate limited, retry in a few seconds": those get one more try.
 * A longer rate limit becomes LlmRateLimitedException (a job then goes back to the queue).
 */
final class RemoteLlmClient implements LlmClient
{
    private const int OVERLOADED_RETRY_DELAY_SECONDS = 3;

    // Used when the provider answers 429 without saying how long to wait.
    private const int DEFAULT_RATE_LIMIT_WAIT_SECONDS = 60;

    /**
     * @param  array<string, string|null>  $apiKeys  API key of each provider, by provider name.
     */
    public function __construct(
        private readonly Prism $prism,
        private readonly LlmModelResolver $modelResolver,
        private readonly ProviderRateLimiter $rateLimiter,
        private readonly array $apiKeys,
        private readonly int $timeoutSeconds,
        private readonly int $maxRateLimitWaitSeconds,
    ) {}

    public function send(LlmRequest $request): LlmResponse
    {
        return $this->sendWith($request, $this->modelResolver->resolve($request->task));
    }

    /**
     * Sends to a given model, skipping the task routing (used to check a provider directly).
     */
    public function sendWith(LlmRequest $request, LlmModel $model): LlmResponse
    {
        if (empty($this->apiKeys[$model->provider])) {
            throw LlmRequestFailedException::missingApiKey($request->task, $model);
        }

        try {
            $text = $this->generate($request, $model);
        } catch (PrismException|HttpClientException $exception) {
            $retryDelay = $this->retryDelayFor($exception);

            if ($retryDelay === null) {
                throw $this->failureFor($request, $model, $exception);
            }

            sleep($retryDelay);
            $text = $this->generateOrFail($request, $model);
        }

        return new LlmResponse($text, $model->provider, $model->model);
    }

    /**
     * Seconds to wait before the one extra try, or null when trying again right away would not help.
     */
    private function retryDelayFor(PrismException|HttpClientException $exception): ?int
    {
        if ($exception instanceof PrismProviderOverloadedException) {
            return self::OVERLOADED_RETRY_DELAY_SECONDS;
        }

        if ($exception instanceof PrismRateLimitedException) {
            $retryAfter = (int) $exception->retryAfter;

            return $retryAfter > 0 && $retryAfter <= $this->maxRateLimitWaitSeconds ? $retryAfter : null;
        }

        return null;
    }

    private function failureFor(LlmRequest $request, LlmModel $model, PrismException|HttpClientException $exception): LlmRequestFailedException
    {
        if ($exception instanceof PrismRateLimitedException) {
            return LlmRateLimitedException::limitReached(
                $request->task,
                $model,
                (int) $exception->retryAfter ?: self::DEFAULT_RATE_LIMIT_WAIT_SECONDS,
                'the provider answered 429',
            );
        }

        return LlmRequestFailedException::for($request->task, $model, $exception);
    }

    private function generateOrFail(LlmRequest $request, LlmModel $model): string
    {
        try {
            return $this->generate($request, $model);
        } catch (PrismException|HttpClientException $exception) {
            throw $this->failureFor($request, $model, $exception);
        }
    }

    private function generate(LlmRequest $request, LlmModel $model): string
    {
        $this->rateLimiter->acquire($request->task, $model);

        return $this->prism->text()
            ->using($model->provider, $model->model)
            ->withSystemPrompt($request->systemPrompt)
            ->withPrompt($request->userPrompt)
            ->withClientOptions(['timeout' => $this->timeoutSeconds])
            ->asText()
            ->text;
    }
}
