<?php

declare(strict_types=1);

namespace App\Infrastructure\Llm;

use App\Contracts\LlmClient;
use App\Data\LlmRequest;
use App\Data\LlmResponse;
use App\Exceptions\LlmRequestFailedException;
use App\Services\Llm\LlmModelResolver;
use Illuminate\Http\Client\RequestException;
use Prism\Prism\Exceptions\PrismException;
use Prism\Prism\Prism;

/**
 * One client for every remote provider supported by Prism; the provider comes from config/llm.php.
 */
final class RemoteLlmClient implements LlmClient
{
    public function __construct(
        private readonly Prism $prism,
        private readonly LlmModelResolver $modelResolver,
        private readonly int $timeoutSeconds,
    ) {}

    public function send(LlmRequest $request): LlmResponse
    {
        $model = $this->modelResolver->resolve($request->task);

        try {
            $response = $this->prism->text()
                ->using($model->provider, $model->model)
                ->withSystemPrompt($request->systemPrompt)
                ->withPrompt($request->userPrompt)
                ->withClientOptions(['timeout' => $this->timeoutSeconds])
                ->asText();
        } catch (PrismException|RequestException $exception) {
            throw LlmRequestFailedException::for($request->task, $model, $exception);
        }

        return new LlmResponse($response->text, $model->provider, $model->model);
    }
}
