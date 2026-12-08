<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Llm;

use App\Data\LlmRequest;
use App\Enums\LlmTask;
use App\Exceptions\LlmRequestFailedException;
use App\Infrastructure\Llm\OllamaLlmClient;
use App\Services\Llm\LlmModelResolver;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Prism\Prism\Prism;
use Tests\TestCase;

class OllamaLlmClientTest extends TestCase
{
    private OllamaLlmClient $client;

    private LlmRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        config(['prism.providers.ollama.url' => 'http://ollama.test']);

        $resolver = new LlmModelResolver(
            ['generate_pull_request' => ['provider' => 'gemini']],
            ['gemini' => ['model' => 'gemini-model'], 'ollama' => ['model' => 'local-model']],
            'ollama',
        );

        $this->client = new OllamaLlmClient($this->app->make(Prism::class), $resolver, timeoutSeconds: 30);
        $this->request = new LlmRequest(LlmTask::GeneratePullRequest, 'System prompt.', 'User prompt.');
    }

    public function test_it_returns_the_local_model_answer(): void
    {
        Http::fake(['ollama.test/*' => Http::response($this->ollamaAnswer('Local answer'))]);

        $response = $this->client->send($this->request);

        $this->assertSame('Local answer', $response->content);
        $this->assertSame('ollama', $response->provider);
        $this->assertSame('local-model', $response->model);
    }

    public function test_it_sends_the_local_model_even_for_a_task_configured_remote(): void
    {
        Http::fake(['ollama.test/*' => Http::response($this->ollamaAnswer('Local answer'))]);

        $this->client->send($this->request);

        Http::assertSent(fn (Request $sent): bool => $sent['model'] === 'local-model');
    }

    public function test_it_sends_the_system_and_user_prompts(): void
    {
        Http::fake(['ollama.test/*' => Http::response($this->ollamaAnswer('Local answer'))]);

        $this->client->send($this->request);

        Http::assertSent(fn (Request $sent): bool => $sent['messages'][0]['content'] === 'System prompt.'
            && $sent['messages'][1]['content'] === 'User prompt.');
    }

    public function test_it_fails_clearly_when_ollama_is_unreachable(): void
    {
        Http::fake(['ollama.test/*' => Http::failedConnection()]);

        $this->expectException(LlmRequestFailedException::class);

        $this->client->send($this->request);
    }

    public function test_it_fails_clearly_when_ollama_answers_with_an_error(): void
    {
        Http::fake(['ollama.test/*' => Http::response(['error' => 'model "local-model" not found'], 404)]);

        $this->expectException(LlmRequestFailedException::class);

        $this->client->send($this->request);
    }

    /**
     * @return array<string, mixed>
     */
    private function ollamaAnswer(string $content): array
    {
        return [
            'model' => 'local-model',
            'message' => ['role' => 'assistant', 'content' => $content],
            'done' => true,
            'done_reason' => 'stop',
            'prompt_eval_count' => 10,
            'eval_count' => 5,
        ];
    }
}
