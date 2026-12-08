<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Llm;

use App\Data\LlmRequest;
use App\Enums\LlmTask;
use App\Exceptions\InvalidLlmResponseException;
use App\Services\Llm\JsonLlmService;
use Tests\Fakes\FakeLlmClient;
use Tests\TestCase;

class JsonLlmServiceTest extends TestCase
{
    private FakeLlmClient $llmClient;

    private JsonLlmService $jsonLlmService;

    private LlmRequest $request;

    /** @var array<string, string> */
    private array $rules = [
        'title' => 'required|string',
        'line' => 'required|integer|min:1',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->llmClient = new FakeLlmClient;
        $this->jsonLlmService = new JsonLlmService($this->llmClient, $this->app->make('validator'));
        $this->request = new LlmRequest(LlmTask::GeneratePullRequest, 'system prompt', 'user prompt');
    }

    public function test_it_returns_the_decoded_payload_when_the_answer_is_valid(): void
    {
        $this->llmClient->queueJsonResponse(['title' => 'Fix totals', 'line' => 4]);

        $payload = $this->jsonLlmService->request($this->request, $this->rules)->payload;

        $this->assertSame(['title' => 'Fix totals', 'line' => 4], $payload);
    }

    public function test_it_accepts_json_wrapped_in_a_markdown_code_fence(): void
    {
        $this->llmClient->queueResponse("```json\n{\"title\": \"Fix totals\", \"line\": 4}\n```");

        $payload = $this->jsonLlmService->request($this->request, $this->rules)->payload;

        $this->assertSame(['title' => 'Fix totals', 'line' => 4], $payload);
    }

    public function test_it_accepts_unescaped_backslashes_such_as_php_namespaces(): void
    {
        $this->llmClient->queueResponse('{"title": "namespace App\Actions;\nuse App\Models\User;", "line": 4}');

        $payload = $this->jsonLlmService->request($this->request, $this->rules)->payload;

        $this->assertSame("namespace App\\Actions;\nuse App\\Models\\User;", $payload['title']);
    }

    public function test_it_keeps_correctly_escaped_backslashes_when_repairing_lone_ones(): void
    {
        $this->llmClient->queueResponse('{"title": "use App\\\\Models\\\\User; use App\Actions\Pay;", "line": 4}');

        $payload = $this->jsonLlmService->request($this->request, $this->rules)->payload;

        $this->assertSame('use App\\Models\\User; use App\\Actions\\Pay;', $payload['title']);
    }

    public function test_it_reads_an_escaped_dollar_sign_as_a_plain_dollar_sign(): void
    {
        $this->llmClient->queueResponse('{"title": "namespace App\Jobs; \$this->orderId = \$orderId;", "line": 4}');

        $payload = $this->jsonLlmService->request($this->request, $this->rules)->payload;

        $this->assertSame('namespace App\\Jobs; $this->orderId = $orderId;', $payload['title']);
    }

    public function test_it_asks_again_when_the_first_answer_is_not_json(): void
    {
        $this->llmClient
            ->queueResponse('Sure! Here is your pull request.')
            ->queueJsonResponse(['title' => 'Fix totals', 'line' => 4]);

        $payload = $this->jsonLlmService->request($this->request, $this->rules)->payload;

        $this->assertSame(['title' => 'Fix totals', 'line' => 4], $payload);
        $this->assertCount(2, $this->llmClient->receivedRequests());
    }

    public function test_it_asks_again_when_the_first_answer_breaks_the_rules(): void
    {
        $this->llmClient
            ->queueJsonResponse(['title' => 'Fix totals', 'line' => 0])
            ->queueJsonResponse(['title' => 'Fix totals', 'line' => 4]);

        $payload = $this->jsonLlmService->request($this->request, $this->rules)->payload;

        $this->assertSame(['title' => 'Fix totals', 'line' => 4], $payload);
    }

    public function test_the_second_attempt_tells_the_model_what_was_wrong(): void
    {
        $this->llmClient
            ->queueJsonResponse(['title' => 'Fix totals'])
            ->queueJsonResponse(['title' => 'Fix totals', 'line' => 4]);

        $this->jsonLlmService->request($this->request, $this->rules);

        $secondRequest = $this->llmClient->receivedRequests()[1];
        $this->assertStringContainsString('The line field is required.', $secondRequest->userPrompt);
    }

    public function test_it_fails_with_a_clear_error_after_two_invalid_answers(): void
    {
        $this->llmClient
            ->queueResponse('not json')
            ->queueResponse('still not json');

        $this->expectException(InvalidLlmResponseException::class);
        $this->expectExceptionMessage('generate_pull_request');

        $this->jsonLlmService->request($this->request, $this->rules);
    }

    public function test_it_tells_which_model_answered(): void
    {
        $this->llmClient->queueJsonResponse(['title' => 'Fix totals', 'line' => 4]);

        $response = $this->jsonLlmService->request($this->request, $this->rules);

        $this->assertSame('fake/fake-model', $response->answeredBy());
    }

    public function test_extra_fields_are_accepted_by_default(): void
    {
        $this->llmClient->queueJsonResponse(['title' => 'Fix totals', 'line' => 4, 'author' => 'Maria']);

        $this->assertSame('Maria', $this->jsonLlmService->request($this->request, $this->rules)->payload['author']);
    }

    public function test_extra_fields_are_refused_when_asked(): void
    {
        $this->llmClient->queueJsonResponse(['title' => 'Fix totals', 'line' => 4, 'author' => 'Maria']);
        $this->llmClient->queueJsonResponse(['title' => 'Fix totals', 'line' => 4, 'author' => 'Maria']);

        $this->expectException(InvalidLlmResponseException::class);
        $this->expectExceptionMessage('fields that were not asked for: author');

        $this->jsonLlmService->request($this->request, $this->rules, rejectUnknownKeys: true);
    }

    public function test_only_the_asked_fields_pass_when_extra_fields_are_refused(): void
    {
        $this->llmClient->queueJsonResponse(['title' => 'Fix totals', 'line' => 4]);

        $this->assertSame(4, $this->jsonLlmService->request($this->request, $this->rules, rejectUnknownKeys: true)->payload['line']);
    }
}
