<?php

declare(strict_types=1);

namespace Tests\Feature\PullRequests;

use App\Contracts\LlmClient;
use App\Data\PullRequestTarget;
use App\Data\PullRequestTopic;
use App\Enums\Level;
use App\Enums\PullRequestStatus;
use App\Enums\Track;
use App\Jobs\ValidateAnswerKeyJob;
use App\Models\PullRequest;
use App\Repositories\PullRequestRepository;
use App\Services\PullRequests\IssuePresenceDraw;
use App\UseCases\PullRequests\GeneratePullRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class GeneratePullRequestTest extends TestCase
{
    use RefreshDatabase;

    private FakeLlmClient $llmClient;

    private PullRequestTarget $target;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);
        $this->drawIssues(true);
        $this->target = new PullRequestTarget(Track::Main, Level::Dev2, new PullRequestTopic('async_concurrency', 'job idempotency'), 4);
    }

    public function test_it_saves_the_pull_request_with_the_requested_track_level_topic_and_difficulty(): void
    {
        $this->llmClient->queueJsonResponse(PullRequestExamples::generatorPayload());

        $saved = $this->generate()->fresh();

        $this->assertSame(Track::Main, $saved->track);
        $this->assertSame(Level::Dev2, $saved->level);
        $this->assertSame('async_concurrency', $saved->domain);
        $this->assertSame('job idempotency', $saved->topic);
        $this->assertSame(4, $saved->difficulty);
        $this->assertSame('php', $saved->language);
    }

    public function test_the_new_pull_request_waits_for_validation(): void
    {
        $this->llmClient->queueJsonResponse(PullRequestExamples::generatorPayload());

        $this->assertSame(PullRequestStatus::Validating, $this->generate()->fresh()->status);
    }

    public function test_it_saves_the_diff_built_in_php(): void
    {
        $this->llmClient->queueJsonResponse(PullRequestExamples::generatorPayload());

        $diff = $this->generate()->fresh()->diff;

        $this->assertStringContainsString('+++ b/'.PullRequestExamples::FILE_PATH, $diff);
        $this->assertStringContainsString('-old();', $diff);
    }

    public function test_it_sends_the_pull_request_to_validation(): void
    {
        $this->llmClient->queueJsonResponse(PullRequestExamples::generatorPayload());

        $saved = $this->generate();

        Queue::assertPushed(ValidateAnswerKeyJob::class, fn (ValidateAnswerKeyJob $job): bool => $job->pullRequestId === $saved->id);
    }

    public function test_the_code_decides_that_the_pull_request_has_problems(): void
    {
        $this->llmClient->queueJsonResponse(PullRequestExamples::generatorPayload());

        $this->generate();

        $this->assertStringContainsString('MUST contain', $this->llmClient->receivedRequests()[0]->systemPrompt);
    }

    public function test_the_code_decides_that_the_pull_request_is_correct(): void
    {
        $this->drawIssues(false);
        $payload = PullRequestExamples::generatorPayload();
        $payload['answer_key']['issues'] = [];
        $this->llmClient->queueJsonResponse($payload);

        $saved = $this->generate()->fresh();

        $this->assertStringContainsString('MUST be correct and ready to merge', $this->llmClient->receivedRequests()[0]->systemPrompt);
        $this->assertFalse($saved->has_issues);
    }

    public function test_it_tells_the_generator_the_problems_of_recent_pull_requests(): void
    {
        (new PullRequestRepository)->create(PullRequestExamples::generated(), diff: '');
        $this->llmClient->queueJsonResponse(PullRequestExamples::generatorPayload());

        $this->generate();

        $this->assertStringContainsString('Charge is not idempotent', $this->llmClient->receivedRequests()[0]->systemPrompt);
    }

    private function generate(): PullRequest
    {
        return $this->app->make(GeneratePullRequest::class)->execute($this->target);
    }

    private function drawIssues(bool $withIssues): void
    {
        $this->app->instance(IssuePresenceDraw::class, new IssuePresenceDraw(
            cleanRatio: 0.25,
            randomFraction: fn (): float => $withIssues ? 0.9 : 0.1,
        ));
    }
}
