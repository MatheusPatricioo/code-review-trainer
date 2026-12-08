<?php

declare(strict_types=1);

namespace Tests\Feature\Jobs;

use App\Contracts\LlmClient;
use App\Data\PullRequestTarget;
use App\Data\PullRequestTopic;
use App\Enums\Level;
use App\Enums\Track;
use App\Jobs\GeneratePullRequestJob;
use App\Jobs\Middleware\RetryWhenLlmRateLimited;
use App\Jobs\ValidateAnswerKeyJob;
use App\Models\PullRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class GeneratePullRequestJobTest extends TestCase
{
    use RefreshDatabase;

    private FakeLlmClient $llmClient;

    private PullRequestTarget $target;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        config(['review.max_generation_attempts' => 3, 'review.clean_pull_request_ratio' => 0.0]);
        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);
        $this->target = new PullRequestTarget(Track::Main, Level::Dev1, new PullRequestTopic('async_concurrency', 'job idempotency'), 2);
    }

    public function test_it_generates_a_pull_request_and_sends_it_to_validation_on_demand(): void
    {
        $this->llmClient->queueJsonResponse(PullRequestExamples::generatorPayload());

        $this->runJob(new GeneratePullRequestJob($this->target, attempt: 2));

        $this->assertSame(1, PullRequest::query()->count());
        Queue::assertPushed(ValidateAnswerKeyJob::class, fn (ValidateAnswerKeyJob $job): bool => $job->attempt === 2 && $job->regenerateOnRejection);
    }

    public function test_an_invalid_generation_is_tried_again_while_attempts_are_left(): void
    {
        $this->generatorAnswersInvalidJsonTwice();

        $this->runJob(new GeneratePullRequestJob($this->target, attempt: 1));

        Queue::assertPushed(GeneratePullRequestJob::class, fn (GeneratePullRequestJob $job): bool => $job->attempt === 2);
    }

    public function test_an_invalid_generation_is_not_tried_again_after_the_last_attempt(): void
    {
        $this->generatorAnswersInvalidJsonTwice();

        $this->runJob(new GeneratePullRequestJob($this->target, attempt: 3));

        Queue::assertNotPushed(GeneratePullRequestJob::class);
        $this->assertSame(0, PullRequest::query()->count());
    }

    public function test_it_goes_back_to_the_queue_when_a_free_tier_limit_is_reached(): void
    {
        $this->assertInstanceOf(RetryWhenLlmRateLimited::class, (new GeneratePullRequestJob($this->target, attempt: 1))->middleware()[0]);
    }

    private function runJob(GeneratePullRequestJob $job): void
    {
        $this->app->call([$job, 'handle']);
    }

    private function generatorAnswersInvalidJsonTwice(): void
    {
        $this->llmClient->queueResponse('not json')->queueResponse('still not json');
    }
}
