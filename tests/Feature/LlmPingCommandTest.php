<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LlmPingCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'prism.providers.groq.url' => 'http://groq.test',
            'prism.providers.groq.api_key' => 'test-key',
            'prism.providers.ollama.url' => 'http://ollama.test',
            'llm.providers.groq.model' => 'groq-model',
            'llm.providers.ollama.model' => 'local-model',
        ]);
    }

    public function test_it_shows_the_answer_of_a_remote_provider_with_its_model_and_time(): void
    {
        Http::fake(['groq.test/*' => Http::response($this->groqAnswer('Pong from Groq.'))]);

        $this->artisan('llm:ping', ['provider' => 'groq'])
            ->expectsOutputToContain('Pong from Groq.')
            ->expectsOutputToContain('groq / groq-model')
            ->expectsOutputToContain('seconds')
            ->assertSuccessful();
    }

    public function test_it_pings_the_provider_default_model(): void
    {
        Http::fake(['groq.test/*' => Http::response($this->groqAnswer('Pong from Groq.'))]);

        $this->artisan('llm:ping', ['provider' => 'groq'])->assertSuccessful();

        Http::assertSent(fn (Request $sent): bool => $sent['model'] === 'groq-model');
    }

    public function test_it_pings_the_local_model(): void
    {
        Http::fake(['ollama.test/*' => Http::response([
            'model' => 'local-model',
            'message' => ['role' => 'assistant', 'content' => 'Pong from Ollama.'],
            'done' => true,
            'done_reason' => 'stop',
        ])]);

        $this->artisan('llm:ping', ['provider' => 'ollama'])
            ->expectsOutputToContain('Pong from Ollama.')
            ->expectsOutputToContain('ollama / local-model')
            ->assertSuccessful();
    }

    public function test_it_fails_clearly_for_an_unknown_provider(): void
    {
        $this->artisan('llm:ping', ['provider' => 'unknown'])
            ->expectsOutputToContain('"unknown" is not listed')
            ->assertFailed();
    }

    public function test_it_fails_clearly_without_calling_a_provider_that_has_no_api_key(): void
    {
        config(['prism.providers.groq.api_key' => '']);
        Http::fake();

        $this->artisan('llm:ping', ['provider' => 'groq'])
            ->expectsOutputToContain('GROQ_API_KEY')
            ->assertFailed();

        Http::assertNothingSent();
    }

    public function test_it_fails_clearly_when_the_provider_is_unreachable(): void
    {
        Http::fake(['groq.test/*' => Http::failedConnection()]);

        $this->artisan('llm:ping', ['provider' => 'groq'])
            ->expectsOutputToContain('failed on groq / groq-model')
            ->assertFailed();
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
