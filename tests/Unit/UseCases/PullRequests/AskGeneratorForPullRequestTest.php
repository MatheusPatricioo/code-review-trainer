<?php

declare(strict_types=1);

namespace Tests\Unit\UseCases\PullRequests;

use App\Contracts\LlmClient;
use App\Enums\Level;
use App\Enums\LlmTask;
use App\Exceptions\InvalidLlmResponseException;
use App\UseCases\PullRequests\AskGeneratorForPullRequest;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class AskGeneratorForPullRequestTest extends TestCase
{
    private FakeLlmClient $llmClient;

    private AskGeneratorForPullRequest $askGenerator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);
        $this->askGenerator = $this->app->make(AskGeneratorForPullRequest::class);
    }

    public function test_it_sends_the_generation_task(): void
    {
        $this->llmClient->queueJsonResponse(PullRequestExamples::generatorPayload());

        $this->askGenerator->execute(PullRequestExamples::specification(), problemsToAvoid: []);

        $this->assertSame(LlmTask::GeneratePullRequest, $this->llmClient->receivedRequests()[0]->task);
    }

    public function test_it_tells_the_generator_the_level_domain_topic_difficulty_and_language(): void
    {
        $this->llmClient->queueJsonResponse(PullRequestExamples::generatorPayload());

        $this->askGenerator->execute(PullRequestExamples::specification(), problemsToAvoid: []);

        $systemPrompt = $this->llmClient->receivedRequests()[0]->systemPrompt;
        $this->assertStringContainsString('Level: dev_1. '.Level::Dev1->generationGuidelines(), $systemPrompt);
        $this->assertStringContainsString('Domain: async_concurrency', $systemPrompt);
        $this->assertStringContainsString('Topic: job idempotency', $systemPrompt);
        $this->assertStringContainsString('Difficulty inside the level: 2 of 5', $systemPrompt);
        $this->assertStringContainsString('in php projects', $systemPrompt);
    }

    public function test_it_asks_for_the_texts_i_read_in_brazilian_portuguese_and_the_code_in_english(): void
    {
        $this->llmClient->queueJsonResponse(PullRequestExamples::generatorPayload());

        $this->askGenerator->execute(PullRequestExamples::specification(), problemsToAvoid: []);

        $systemPrompt = $this->llmClient->receivedRequests()[0]->systemPrompt;
        $this->assertStringContainsString('in Brazilian Portuguese', $systemPrompt);
        $this->assertStringContainsString('The code itself stays in English', $systemPrompt);
    }

    public function test_it_asks_for_real_problems_when_the_code_decided_so(): void
    {
        $this->llmClient->queueJsonResponse(PullRequestExamples::generatorPayload());

        $this->askGenerator->execute(PullRequestExamples::specification(withIssues: true), problemsToAvoid: []);

        $this->assertStringContainsString('MUST contain', $this->llmClient->receivedRequests()[0]->systemPrompt);
    }

    public function test_it_asks_for_a_correct_pull_request_when_the_code_decided_so(): void
    {
        $payload = PullRequestExamples::generatorPayload();
        $payload['answer_key']['issues'] = [];
        $this->llmClient->queueJsonResponse($payload);

        $this->askGenerator->execute(PullRequestExamples::specification(withIssues: false), problemsToAvoid: []);

        $this->assertStringContainsString('MUST be correct and ready to merge', $this->llmClient->receivedRequests()[0]->systemPrompt);
    }

    public function test_it_tells_the_generator_which_problems_to_avoid(): void
    {
        $this->llmClient->queueJsonResponse(PullRequestExamples::generatorPayload());

        $this->askGenerator->execute(PullRequestExamples::specification(), problemsToAvoid: ['N+1 query inside loop', 'Missing index']);

        $systemPrompt = $this->llmClient->receivedRequests()[0]->systemPrompt;
        $this->assertStringContainsString('N+1 query inside loop', $systemPrompt);
        $this->assertStringContainsString('Missing index', $systemPrompt);
    }

    public function test_it_does_not_mention_problems_to_avoid_when_there_are_none(): void
    {
        $this->llmClient->queueJsonResponse(PullRequestExamples::generatorPayload());

        $this->askGenerator->execute(PullRequestExamples::specification(), problemsToAvoid: []);

        $this->assertStringNotContainsString('Recent pull requests', $this->llmClient->receivedRequests()[0]->systemPrompt);
    }

    public function test_it_asks_dev_3_pull_requests_for_deep_dive_concepts(): void
    {
        $payload = PullRequestExamples::generatorPayload();
        $payload['answer_key']['expected_deep_dive_concepts'] = ['at-least-once delivery'];
        $this->llmClient->queueJsonResponse($payload);

        $this->askGenerator->execute(PullRequestExamples::specification(Level::Dev3), problemsToAvoid: []);

        $this->assertStringContainsString('2 to 5 concepts', $this->llmClient->receivedRequests()[0]->systemPrompt);
    }

    public function test_it_asks_ai_architecture_pull_requests_for_deep_dive_concepts(): void
    {
        $payload = PullRequestExamples::generatorPayload();
        $payload['answer_key']['expected_deep_dive_concepts'] = ['fallback between providers'];
        $this->llmClient->queueJsonResponse($payload);

        $this->askGenerator->execute(PullRequestExamples::specification(Level::AiArchitecture), problemsToAvoid: []);

        $this->assertStringContainsString('2 to 5 concepts', $this->llmClient->receivedRequests()[0]->systemPrompt);
    }

    public function test_an_ai_track_pull_request_integrates_an_llm_with_prism(): void
    {
        $this->llmClient->queueJsonResponse(PullRequestExamples::generatorPayload());

        $this->askGenerator->execute(PullRequestExamples::specification(Level::AiApplied), problemsToAvoid: []);

        $systemPrompt = $this->llmClient->receivedRequests()[0]->systemPrompt;
        $this->assertStringContainsString('integrates an LLM with Prism', $systemPrompt);
        $this->assertStringContainsString('agent loop without an iteration limit', $systemPrompt);
    }

    public function test_a_main_track_pull_request_does_not_ask_for_llm_code(): void
    {
        $this->llmClient->queueJsonResponse(PullRequestExamples::generatorPayload());

        $this->askGenerator->execute(PullRequestExamples::specification(Level::Dev2), problemsToAvoid: []);

        $this->assertStringNotContainsString('Prism', $this->llmClient->receivedRequests()[0]->systemPrompt);
    }

    public function test_an_ai_fundamentals_pull_request_has_one_main_problem_like_dev_1(): void
    {
        $this->llmClient->queueJsonResponse(PullRequestExamples::generatorPayload());

        $this->askGenerator->execute(PullRequestExamples::specification(Level::AiFundamentals), problemsToAvoid: []);

        $this->assertStringContainsString('ONE main real problem', $this->llmClient->receivedRequests()[0]->systemPrompt);
    }

    public function test_an_ai_fundamentals_pull_request_with_three_files_is_refused(): void
    {
        $payload = PullRequestExamples::generatorPayload();
        $payload['files'][] = ['path' => 'app/Second.php', 'status' => 'added', 'before' => '', 'after' => "<?php\n"];
        $payload['files'][] = ['path' => 'app/Third.php', 'status' => 'added', 'before' => '', 'after' => "<?php\n"];
        $this->llmClient->queueJsonResponse($payload)->queueJsonResponse($payload);

        $this->expectException(InvalidLlmResponseException::class);

        $this->askGenerator->execute(PullRequestExamples::specification(Level::AiFundamentals), problemsToAvoid: []);
    }

    public function test_it_returns_the_parsed_pull_request_with_the_model_that_wrote_it(): void
    {
        $this->llmClient->queueJsonResponse(PullRequestExamples::generatorPayload());

        $pullRequest = $this->askGenerator->execute(PullRequestExamples::specification(), problemsToAvoid: []);

        $this->assertSame(7, $pullRequest->answerKey->issues[0]->lines->start);
        $this->assertSame('fake/fake-model', $pullRequest->generatedBy);
    }

    public function test_a_dev_1_pull_request_with_three_files_is_refused(): void
    {
        $payload = PullRequestExamples::generatorPayload();
        $payload['files'][] = ['path' => 'app/Second.php', 'status' => 'added', 'before' => '', 'after' => "<?php\n"];
        $payload['files'][] = ['path' => 'app/Third.php', 'status' => 'added', 'before' => '', 'after' => "<?php\n"];
        $this->llmClient->queueJsonResponse($payload)->queueJsonResponse($payload);

        $this->expectException(InvalidLlmResponseException::class);

        $this->askGenerator->execute(PullRequestExamples::specification(), problemsToAvoid: []);
    }

    public function test_a_pull_request_without_distractors_is_refused(): void
    {
        $payload = PullRequestExamples::generatorPayload();
        $payload['answer_key']['distractors'] = [];
        $this->llmClient->queueJsonResponse($payload)->queueJsonResponse($payload);

        $this->expectException(InvalidLlmResponseException::class);

        $this->askGenerator->execute(PullRequestExamples::specification(), problemsToAvoid: []);
    }
}
