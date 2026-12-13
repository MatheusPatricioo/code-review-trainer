<?php

declare(strict_types=1);

namespace Tests\Feature\PullRequests;

use App\Data\PullRequestTopic;
use App\Jobs\GeneratePullRequestJob;
use App\Models\PullRequest;
use App\Repositories\PullRequestRepository;
use App\Repositories\TrainingSettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class InterleavingTest extends TestCase
{
    use RefreshDatabase;

    private PullRequestRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        config(['review.max_same_domain_in_a_row' => 2]);
        // The example pull requests have difficulty 2.
        (new TrainingSettingsRepository)->current()->update(['difficulty' => 2]);
        $this->repository = new PullRequestRepository;
        $this->review($this->readyPullRequest('database', 'indexes'));
        $this->review($this->readyPullRequest('database', 'transactions'));
    }

    public function test_after_two_pull_requests_of_a_domain_a_ready_one_of_another_domain_comes_next(): void
    {
        $this->readyPullRequest('database', 'locks');
        $security = $this->readyPullRequest('security', 'authorization (policies, IDOR)');

        $this->post(route('pull-requests.store'))->assertRedirect(route('pull-requests.show', $security));
    }

    public function test_after_two_pull_requests_of_a_domain_a_ready_one_of_that_domain_is_not_offered(): void
    {
        $this->readyPullRequest('database', 'locks');

        $this->post(route('pull-requests.store'))->assertRedirect(route('pull-requests.waiting'));
    }

    public function test_after_two_pull_requests_of_a_domain_the_generated_one_is_of_another_domain(): void
    {
        $this->post(route('pull-requests.store'));

        Queue::assertPushed(GeneratePullRequestJob::class, fn (GeneratePullRequestJob $job): bool => $job->target->topic->domain !== 'database');
    }

    public function test_training_a_topic_ignores_the_interleaving(): void
    {
        $locks = $this->readyPullRequest('database', 'locks');

        $this->post(route('pull-requests.store'), ['domain' => 'database', 'topic' => 'locks'])
            ->assertRedirect(route('pull-requests.show', $locks));
    }

    private function readyPullRequest(string $domain, string $topic): PullRequest
    {
        $pullRequest = $this->repository->create(PullRequestExamples::generated(topic: new PullRequestTopic($domain, $topic)), diff: '');
        $this->repository->markReady($pullRequest, 'groq/groq-model');

        return $pullRequest;
    }

    private function review(PullRequest $pullRequest): void
    {
        $this->post(route('reviews.store', $pullRequest), [
            'action' => 'approve_and_merge',
            'general_comment' => '',
            'time_spent_seconds' => 95,
            'self_explanation' => 'It adds a query and looks right, so I approve.',
            'confidence' => 'sure',
            'comments' => [],
        ])->assertSessionHasNoErrors();
    }
}
