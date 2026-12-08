<?php

declare(strict_types=1);

namespace Tests\Feature\PullRequests;

use App\Contracts\LlmClient;
use App\Enums\LlmTask;
use App\Enums\PullRequestStatus;
use App\Exceptions\SameModelValidationException;
use App\Models\PullRequest;
use App\Repositories\PullRequestRepository;
use App\Services\Llm\LlmModelResolver;
use App\UseCases\PullRequests\ValidateAnswerKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

/**
 * The pull request of PullRequestExamples has issue-1 at lines 5-6 of PullRequestExamples::FILE_PATH.
 */
class ValidateAnswerKeyTest extends TestCase
{
    use RefreshDatabase;

    private FakeLlmClient $llmClient;

    private PullRequestRepository $repository;

    private PullRequest $pullRequest;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'llm.tasks.generate_pull_request' => ['provider' => 'gemini', 'model' => 'gemini-model'],
            'llm.tasks.review_pull_request_blind' => ['provider' => 'groq', 'model' => 'groq-model'],
        ]);
        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);
        $this->repository = new PullRequestRepository;
        $this->pullRequest = $this->repository->create(PullRequestExamples::generated(), diff: '');
    }

    public function test_it_approves_when_the_validator_agrees_with_the_answer_key(): void
    {
        $this->validatorFinds([$this->finding(6, 6, 'blocker')]);

        $this->validate();

        $saved = $this->pullRequest->fresh();
        $this->assertSame(PullRequestStatus::Ready, $saved->status);
        $this->assertNotNull($saved->validated_at);
    }

    public function test_it_rejects_when_the_validator_did_not_find_the_problem(): void
    {
        $this->validatorFinds([]);

        $this->validate();

        $saved = $this->pullRequest->fresh();
        $this->assertSame(PullRequestStatus::Rejected, $saved->status);
        $this->assertStringContainsString('did not find', $saved->rejection_reason);
    }

    public function test_it_rejects_when_the_answer_key_forgot_a_problem(): void
    {
        $this->validatorFinds([$this->finding(6, 6, 'blocker'), $this->finding(9, 10, 'major')]);

        $this->validate();

        $saved = $this->pullRequest->fresh();
        $this->assertSame(PullRequestStatus::Rejected, $saved->status);
        $this->assertStringContainsString('does not list', $saved->rejection_reason);
    }

    public function test_it_rejects_a_clean_pull_request_that_has_a_problem(): void
    {
        $cleanPullRequest = $this->repository->create(PullRequestExamples::generated(PullRequestExamples::cleanAnswerKey()), diff: '');
        $this->validatorFinds([$this->finding(6, 6, 'major')]);

        $this->app->make(ValidateAnswerKey::class)->execute($cleanPullRequest);

        $this->assertSame(PullRequestStatus::Rejected, $cleanPullRequest->fresh()->status);
    }

    public function test_it_records_the_validator_model(): void
    {
        $this->validatorFinds([$this->finding(6, 6, 'blocker')]);

        $this->validate();

        $this->assertSame('groq/groq-model', $this->pullRequest->fresh()->validated_by);
    }

    public function test_the_validator_reviews_without_seeing_the_answer_key(): void
    {
        $this->validatorFinds([$this->finding(6, 6, 'blocker')]);

        $this->validate();

        $request = $this->llmClient->receivedRequests()[0];
        $this->assertSame(LlmTask::ReviewPullRequestBlind, $request->task);
        $this->assertStringNotContainsString('Charge is not idempotent', $request->systemPrompt.$request->userPrompt);
    }

    public function test_the_validator_sees_each_file_with_line_numbers(): void
    {
        $this->validatorFinds([$this->finding(6, 6, 'blocker')]);

        $this->validate();

        $userPrompt = $this->llmClient->receivedRequests()[0]->userPrompt;
        $this->assertStringContainsString('File: '.PullRequestExamples::FILE_PATH.' (modified)', $userPrompt);
        $this->assertStringContainsString(' 7|         $gateway->charge($this->order);', $userPrompt);
    }

    public function test_it_refuses_to_validate_with_the_generator_model(): void
    {
        config(['llm.tasks.review_pull_request_blind' => ['provider' => 'gemini', 'model' => 'gemini-model']]);
        $this->app->forgetInstance(LlmModelResolver::class);

        try {
            $this->validate();
            $this->fail('Validating with the generator model should be refused.');
        } catch (SameModelValidationException) {
            $this->assertSame(PullRequestStatus::Validating, $this->pullRequest->fresh()->status);
            $this->assertCount(0, $this->llmClient->receivedRequests());
        }
    }

    private function validate(): void
    {
        $this->app->make(ValidateAnswerKey::class)->execute($this->pullRequest);
    }

    /**
     * @param  list<array<string, mixed>>  $findings
     */
    private function validatorFinds(array $findings): void
    {
        $this->llmClient->queueJsonResponse(['findings' => $findings]);
    }

    /**
     * @return array<string, mixed>
     */
    private function finding(int $lineStart, int $lineEnd, string $severity): array
    {
        return [
            'file' => PullRequestExamples::FILE_PATH,
            'line_start' => $lineStart,
            'line_end' => $lineEnd,
            'severity' => $severity,
            'explanation' => 'Found by the validator.',
        ];
    }
}
