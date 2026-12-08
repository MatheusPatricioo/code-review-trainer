<?php

declare(strict_types=1);

namespace Tests\Feature\PullRequests;

use App\Data\PullRequestTopic;
use App\Jobs\GeneratePullRequestJob;
use App\Models\PullRequest;
use App\Repositories\PullRequestRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Support\PullRequestExamples;
use Tests\Support\TeachingExamples;
use Tests\TestCase;

class TrainTopicTest extends TestCase
{
    use RefreshDatabase;

    private PullRequestRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        config(['review.default_level' => 'dev_1']);
        $this->repository = new PullRequestRepository;
    }

    public function test_training_a_topic_opens_a_ready_pull_request_of_that_topic(): void
    {
        $this->readyPullRequest('security', 'XSS');
        $sameTopic = $this->readyPullRequest('database', 'indexes');

        $this->post(route('pull-requests.store'), ['domain' => 'database', 'topic' => 'indexes'])
            ->assertRedirect(route('pull-requests.show', $sameTopic));
    }

    public function test_training_a_topic_without_a_ready_pull_request_generates_one_of_that_topic(): void
    {
        $this->readyPullRequest('security', 'XSS');

        $this->post(route('pull-requests.store'), ['domain' => 'database', 'topic' => 'indexes'])
            ->assertRedirect(route('pull-requests.waiting'));

        Queue::assertPushed(GeneratePullRequestJob::class, fn (GeneratePullRequestJob $job): bool => $job->target->topic->isSameAs(new PullRequestTopic('database', 'indexes')));
    }

    public function test_the_waiting_page_only_opens_a_pull_request_of_the_trained_topic(): void
    {
        $this->post(route('pull-requests.store'), ['domain' => 'database', 'topic' => 'indexes']);
        $this->readyPullRequest('security', 'XSS');

        $this->get(route('pull-requests.waiting'))->assertOk();
    }

    public function test_the_waiting_page_opens_the_pull_request_of_the_trained_topic_once_it_is_ready(): void
    {
        $this->post(route('pull-requests.store'), ['domain' => 'database', 'topic' => 'indexes']);
        $generated = $this->readyPullRequest('database', 'indexes');

        $this->get(route('pull-requests.waiting'))->assertRedirect(route('pull-requests.show', $generated));
    }

    public function test_a_topic_that_is_not_configured_is_refused(): void
    {
        $this->post(route('pull-requests.store'), ['domain' => 'database', 'topic' => 'sharding'])->assertSessionHasErrors('topic');

        Queue::assertNotPushed(GeneratePullRequestJob::class);
    }

    public function test_a_topic_needs_its_domain(): void
    {
        $this->post(route('pull-requests.store'), ['topic' => 'indexes'])->assertSessionHasErrors('domain');
    }

    public function test_a_pending_lesson_still_comes_first(): void
    {
        $lesson = TeachingExamples::lesson(TeachingExamples::failedReview());

        $this->post(route('pull-requests.store'), ['domain' => 'database', 'topic' => 'indexes'])
            ->assertRedirect(route('lessons.show', $lesson));
    }

    private function readyPullRequest(string $domain, string $topic): PullRequest
    {
        $pullRequest = $this->repository->create(PullRequestExamples::generated(topic: new PullRequestTopic($domain, $topic)), diff: '');
        $this->repository->markReady($pullRequest, 'groq/groq-model');

        return $pullRequest;
    }
}
