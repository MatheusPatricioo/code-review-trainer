<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Llm;

use App\Data\LlmModel;
use App\Data\LlmRequest;
use App\Enums\LlmTask;
use App\Exceptions\LlmRateLimitedException;
use App\Exceptions\LlmRequestFailedException;
use App\Exceptions\SameModelValidationException;
use App\Services\Llm\LlmCallContext;
use App\Services\Llm\LlmModelResolver;
use App\Services\Llm\LlmRouter;
use RuntimeException;
use Tests\Fakes\FakeLlmClient;
use Tests\TestCase;

class LlmRouterTest extends TestCase
{
    private FakeLlmClient $remoteClient;

    private FakeLlmClient $localClient;

    private LlmCallContext $callContext;

    private LlmRouter $router;

    protected function setUp(): void
    {
        parent::setUp();

        $this->remoteClient = new FakeLlmClient;
        $this->localClient = new FakeLlmClient;
        $this->callContext = new LlmCallContext;
        $this->router = $this->routerWithTasks([
            'generate_pull_request' => ['provider' => 'gemini'],
            'review_pull_request_blind' => ['provider' => 'groq'],
            'judge_review_explanations' => ['provider' => 'groq'],
            'audit_evaluation' => ['provider' => 'openrouter'],
            'write_report_text' => ['provider' => 'ollama'],
            'extract_resume_technologies' => ['provider' => 'gemini'],
        ]);
    }

    public function test_a_remote_task_goes_to_the_remote_client(): void
    {
        $this->remoteClient->queueResponse('Remote answer');

        $response = $this->router->send($this->requestFor(LlmTask::GeneratePullRequest));

        $this->assertSame('Remote answer', $response->content);
        $this->assertCount(0, $this->localClient->receivedRequests());
    }

    public function test_a_remote_answer_is_not_marked_as_fallback(): void
    {
        $this->remoteClient->queueResponse('Remote answer');

        $response = $this->router->send($this->requestFor(LlmTask::GeneratePullRequest));

        $this->assertFalse($response->usedFallback);
    }

    public function test_a_task_configured_local_goes_to_the_local_client(): void
    {
        $this->localClient->queueResponse('Local answer');

        $response = $this->router->send($this->requestFor(LlmTask::WriteReportText));

        $this->assertSame('Local answer', $response->content);
        $this->assertCount(0, $this->remoteClient->receivedRequests());
    }

    public function test_the_resume_never_goes_to_the_api_even_when_configured_remote(): void
    {
        $this->localClient->queueResponse('["PHP", "Laravel"]');

        $this->router->send($this->requestFor(LlmTask::ExtractResumeTechnologies));

        $this->assertCount(0, $this->remoteClient->receivedRequests());
        $this->assertCount(1, $this->localClient->receivedRequests());
    }

    public function test_it_falls_back_to_the_local_model_when_the_remote_fails(): void
    {
        $this->remoteClient->queueFailure($this->remoteFailure());
        $this->localClient->queueResponse('Local answer');

        $response = $this->router->send($this->requestFor(LlmTask::GeneratePullRequest));

        $this->assertSame('Local answer', $response->content);
        $this->assertTrue($response->usedFallback);
    }

    public function test_the_review_evaluation_falls_back_to_the_local_model(): void
    {
        $this->remoteClient->queueFailure($this->remoteFailure());
        $this->localClient->queueResponse('Local answer');

        $response = $this->router->send($this->requestFor(LlmTask::JudgeReviewExplanations));

        $this->assertTrue($response->usedFallback);
    }

    public function test_a_validation_fails_instead_of_falling_back(): void
    {
        $this->remoteClient->queueFailure($this->remoteFailure());

        $this->expectException(LlmRequestFailedException::class);

        $this->router->send($this->requestFor(LlmTask::ReviewPullRequestBlind));
    }

    public function test_a_failed_validation_never_reaches_another_model(): void
    {
        $this->remoteClient->queueFailure($this->remoteFailure());

        try {
            $this->router->send($this->requestFor(LlmTask::ReviewPullRequestBlind));
        } catch (LlmRequestFailedException) {
        }

        $this->assertCount(0, $this->localClient->receivedRequests());
    }

    public function test_a_failed_audit_never_reaches_another_model(): void
    {
        $this->remoteClient->queueFailure($this->remoteFailure());

        try {
            $this->router->send($this->requestFor(LlmTask::AuditEvaluation));
        } catch (LlmRequestFailedException) {
        }

        $this->assertCount(0, $this->localClient->receivedRequests());
    }

    public function test_it_refuses_a_validation_on_the_generator_model_before_sending_anything(): void
    {
        $router = $this->routerWithTasks([
            'generate_pull_request' => ['provider' => 'gemini'],
            'review_pull_request_blind' => ['provider' => 'gemini'],
        ]);

        try {
            $router->send($this->requestFor(LlmTask::ReviewPullRequestBlind));
            $this->fail('The router should refuse to validate with the generator model.');
        } catch (SameModelValidationException) {
            $this->assertCount(0, $this->remoteClient->receivedRequests());
            $this->assertCount(0, $this->localClient->receivedRequests());
        }
    }

    public function test_an_unexpected_error_is_not_hidden_by_the_fallback(): void
    {
        $this->remoteClient->queueFailure(new RuntimeException('Bug in the client.'));

        $this->expectException(RuntimeException::class);

        $this->router->send($this->requestFor(LlmTask::GeneratePullRequest));
    }

    public function test_a_rate_limit_outside_the_queue_falls_back_to_the_local_model(): void
    {
        $this->remoteClient->queueFailure($this->rateLimited());
        $this->localClient->queueResponse('Local answer');

        $response = $this->router->send($this->requestFor(LlmTask::GeneratePullRequest));

        $this->assertTrue($response->usedFallback);
    }

    public function test_a_rate_limit_inside_the_queue_is_passed_on_to_the_job(): void
    {
        $this->remoteClient->queueFailure($this->rateLimited());

        $this->expectException(LlmRateLimitedException::class);

        $this->callContext->runInsideQueue(fn () => $this->router->send($this->requestFor(LlmTask::GeneratePullRequest)));
    }

    public function test_a_rate_limit_inside_the_queue_never_reaches_the_local_model(): void
    {
        $this->remoteClient->queueFailure($this->rateLimited());

        try {
            $this->callContext->runInsideQueue(fn () => $this->router->send($this->requestFor(LlmTask::GeneratePullRequest)));
        } catch (LlmRateLimitedException) {
        }

        $this->assertCount(0, $this->localClient->receivedRequests());
    }

    public function test_other_failures_inside_the_queue_still_fall_back(): void
    {
        $this->remoteClient->queueFailure($this->remoteFailure());
        $this->localClient->queueResponse('Local answer');

        $response = $this->callContext->runInsideQueue(fn () => $this->router->send($this->requestFor(LlmTask::GeneratePullRequest)));

        $this->assertTrue($response->usedFallback);
    }

    /**
     * @param  array<string, array{provider: string, model?: string}>  $tasks
     */
    private function routerWithTasks(array $tasks): LlmRouter
    {
        $resolver = new LlmModelResolver(
            $tasks,
            [
                'gemini' => ['model' => 'gemini-model'],
                'groq' => ['model' => 'groq-model'],
                'openrouter' => ['model' => 'openrouter-model'],
                'ollama' => ['model' => 'local-model'],
            ],
            'ollama',
        );

        return new LlmRouter($resolver, $this->remoteClient, $this->localClient, $this->callContext);
    }

    private function requestFor(LlmTask $task): LlmRequest
    {
        return new LlmRequest($task, 'System prompt.', 'User prompt.');
    }

    private function rateLimited(): LlmRateLimitedException
    {
        return LlmRateLimitedException::limitReached(
            LlmTask::GeneratePullRequest,
            new LlmModel('gemini', 'gemini-model'),
            retryAfterSeconds: 60,
            reason: 'Free tier limit reached.',
        );
    }

    private function remoteFailure(): LlmRequestFailedException
    {
        return LlmRequestFailedException::for(
            LlmTask::GeneratePullRequest,
            new LlmModel('gemini', 'gemini-model'),
            new RuntimeException('Connection timed out.'),
        );
    }
}
