<?php

declare(strict_types=1);

namespace Tests\Feature\Jobs;

use App\Contracts\LlmClient;
use App\Enums\PullRequestStatus;
use App\Jobs\GeneratePullRequestJob;
use App\Jobs\Middleware\RetryWhenLlmRateLimited;
use App\Jobs\ValidateAnswerKeyJob;
use App\Models\PullRequest;
use App\Repositories\PullRequestRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class ValidateAnswerKeyJobTest extends TestCase
{
    use RefreshDatabase;

    private FakeLlmClient $llmClient;

    private PullRequest $pullRequest;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        config(['review.max_generation_attempts' => 3]);
        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);
        $this->pullRequest = (new PullRequestRepository)->create(PullRequestExamples::generated(), diff: '');
    }

    public function test_it_validates_the_pull_request(): void
    {
        $this->validatorAgrees();

        $this->runJob(new ValidateAnswerKeyJob($this->pullRequest->id, attempt: 1, regenerateOnRejection: true));

        $this->assertSame(PullRequestStatus::Ready, $this->pullRequest->fresh()->status);
        Queue::assertNotPushed(GeneratePullRequestJob::class);
    }

    public function test_a_rejected_pull_request_generated_on_demand_is_generated_again(): void
    {
        $this->validatorDisagrees();

        $this->runJob(new ValidateAnswerKeyJob($this->pullRequest->id, attempt: 1, regenerateOnRejection: true));

        Queue::assertPushed(GeneratePullRequestJob::class, fn (GeneratePullRequestJob $job): bool => $job->attempt === 2
            && $job->target->topic->topic === 'job idempotency'
            && $job->target->level === $this->pullRequest->level
            && $job->target->difficulty === 2);
    }

    public function test_a_rejected_pull_request_from_a_batch_is_not_generated_again(): void
    {
        $this->validatorDisagrees();

        $this->runJob(new ValidateAnswerKeyJob($this->pullRequest->id, attempt: 1, regenerateOnRejection: false));

        Queue::assertNotPushed(GeneratePullRequestJob::class);
    }

    public function test_it_stops_generating_again_after_the_last_attempt(): void
    {
        $this->validatorDisagrees();

        $this->runJob(new ValidateAnswerKeyJob($this->pullRequest->id, attempt: 3, regenerateOnRejection: true));

        Queue::assertNotPushed(GeneratePullRequestJob::class);
    }

    public function test_it_skips_a_pull_request_that_is_no_longer_waiting_for_validation(): void
    {
        (new PullRequestRepository)->markReady($this->pullRequest, 'groq/groq-model');

        $this->runJob(new ValidateAnswerKeyJob($this->pullRequest->id, attempt: 1, regenerateOnRejection: true));

        $this->assertCount(0, $this->llmClient->receivedRequests());
    }

    public function test_it_goes_back_to_the_queue_when_a_free_tier_limit_is_reached(): void
    {
        $middleware = (new ValidateAnswerKeyJob($this->pullRequest->id, attempt: 1, regenerateOnRejection: true))->middleware();

        $this->assertInstanceOf(RetryWhenLlmRateLimited::class, $middleware[0]);
    }

    private function runJob(ValidateAnswerKeyJob $job): void
    {
        $this->app->call([$job, 'handle']);
    }

    private function validatorAgrees(): void
    {
        $this->llmClient->queueJsonResponse(['findings' => [
            ['file' => PullRequestExamples::FILE_PATH, 'line_start' => 6, 'line_end' => 6, 'severity' => 'blocker', 'explanation' => 'Not idempotent.'],
        ]]);
    }

    private function validatorDisagrees(): void
    {
        $this->llmClient->queueJsonResponse(['findings' => []]);
    }
}
