<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Llm;

use App\Data\LlmRequest;
use App\Enums\LlmTask;
use App\Exceptions\LlmRequestFailedException;
use App\Infrastructure\Llm\RemoteLlmClient;
use App\Services\Llm\LlmModelResolver;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Prism\Prism\Prism;
use Tests\TestCase;

class RemoteLlmClientTest extends TestCase
{
    private LlmModelResolver $resolver;

    private LlmRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        config(['prism.providers.groq.url' => 'http://groq.test']);

        $this->resolver = new LlmModelResolver(
            ['generate_pull_request' => ['provider' => 'groq']],
            ['groq' => ['model' => 'groq-model'], 'ollama' => ['model' => 'local-model']],
            'ollama',
        );
        $this->request = new LlmRequest(LlmTask::GeneratePullRequest, 'System prompt.', 'User prompt.');
    }

    public function test_it_returns_the_remote_answer(): void
    {
        Http::fake(['groq.test/*' => Http::response($this->groqAnswer('Remote answer'))]);

        $response = $this->clientWithApiKey('test-key')->send($this->request);

        $this->assertSame('Remote answer', $response->content);
        $this->assertSame('groq', $response->provider);
        $this->assertSame('groq-model', $response->model);
        $this->assertFalse($response->usedFallback);
    }

    public function test_it_sends_the_model_configured_for_the_task(): void
    {
        Http::fake(['groq.test/*' => Http::response($this->groqAnswer('Remote answer'))]);

        $this->clientWithApiKey('test-key')->send($this->request);

        Http::assertSent(fn (Request $sent): bool => $sent['model'] === 'groq-model');
    }

    public function test_it_fails_without_calling_the_provider_when_the_api_key_is_missing(): void
    {
        Http::fake();

        try {
            $this->clientWithApiKey('')->send($this->request);
            $this->fail('The request should fail without an API key.');
        } catch (LlmRequestFailedException) {
            Http::assertNothingSent();
        }
    }

    public function test_it_fails_clearly_when_the_provider_is_unreachable(): void
    {
        Http::fake(['groq.test/*' => Http::failedConnection()]);

        $this->expectException(LlmRequestFailedException::class);

        $this->clientWithApiKey('test-key')->send($this->request);
    }

    public function test_it_fails_clearly_when_the_provider_answers_with_an_error(): void
    {
        Http::fake(['groq.test/*' => Http::response(['error' => ['message' => 'Invalid request']], 400)]);

        $this->expectException(LlmRequestFailedException::class);

        $this->clientWithApiKey('test-key')->send($this->request);
    }

    private function clientWithApiKey(string $apiKey): RemoteLlmClient
    {
        return new RemoteLlmClient(
            $this->app->make(Prism::class),
            $this->resolver,
            apiKeys: ['groq' => $apiKey],
            timeoutSeconds: 30,
            maxRateLimitWaitSeconds: 0,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function groqAnswer(string $content): array
    {
        return [
            'id' => 'chatcmpl-1',
            'model' => 'groq-model',
            'choices' => [
                ['index' => 0, 'message' => ['role' => 'assistant', 'content' => $content], 'finish_reason' => 'stop'],
            ],
            'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 5],
        ];
    }
}
