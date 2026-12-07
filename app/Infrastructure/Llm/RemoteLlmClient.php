<?php

declare(strict_types=1);

namespace App\Infrastructure\Llm;

use App\Contracts\LlmClient;
use App\Data\LlmModel;
use App\Data\LlmRequest;
use App\Data\LlmResponse;
use App\Exceptions\LlmRequestFailedException;
use App\Services\Llm\LlmModelResolver;
use Illuminate\Http\Client\RequestException;
use Prism\Prism\Exceptions\PrismException;
use Prism\Prism\Exceptions\PrismProviderOverloadedException;
use Prism\Prism\Prism;

/**
 * One client for every remote provider supported by Prism; the provider comes from config/llm.php.
 */
final class RemoteLlmClient implements LlmClient
{
    /** Free tiers are often briefly overloaded: wait this long and try once more. */
    private const int OVERLOADED_RETRY_DELAY_SECONDS = 3;

    public function __construct(
        private readonly Prism $prism,
        private readonly LlmModelResolver $modelResolver,
        private readonly int $timeoutSeconds,
    ) {}

    public function send(LlmRequest $request): LlmResponse
    {
        $model = $this->modelResolver->resolve($request->task);

        try {
            $text = $this->generate($request, $model);
        } catch (PrismProviderOverloadedException) {
            sleep(self::OVERLOADED_RETRY_DELAY_SECONDS);

            try {
                $text = $this->generate($request, $model);
            } catch (PrismException|RequestException $exception) {
                throw LlmRequestFailedException::for($request->task, $model, $exception);
            }
        } catch (PrismException|RequestException $exception) {
            throw LlmRequestFailedException::for($request->task, $model, $exception);
        }

        return new LlmResponse($text, $model->provider, $model->model);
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
