<?php

declare(strict_types=1);

namespace Tests\Feature\Progress;

use App\Data\PullRequestTopic;
use App\Jobs\GeneratePullRequestJob;
use App\Models\PullRequest;
use App\Models\TopicProgress;
use App\Repositories\PullRequestRepository;
use App\Repositories\TrainingSettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class TrainingPrioritiesTest extends TestCase
{
    use RefreshDatabase;

    private PullRequestRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        Carbon::setTestNow('2026-12-08 10:00:00');
        config(['progress.weak_topic_chance' => 0.0]);
        // The example pull requests have difficulty 2.
        (new TrainingSettingsRepository)->current()->update(['difficulty' => 2]);
        $this->repository = new PullRequestRepository;

        TopicProgress::query()->create([
            'track' => 'main',
            'level' => 'dev_1',
            'domain' => 'database',
            'topic' => 'indexes',
            'correct_count' => 2,
            'average_score' => 8.5,
            'mastered' => true,
            'next_review_at' => '2026-12-07 10:00:00',
        ]);
    }

    public function test_the_next_pull_request_is_a_ready_one_about_a_due_review(): void
    {
        $this->readyPullRequest('security', 'XSS');
        $dueReview = $this->readyPullRequest('database', 'indexes');

        $this->post(route('pull-requests.store'))->assertRedirect(route('pull-requests.show', $dueReview));
    }

    public function test_without_a_ready_pull_request_the_generated_one_is_about_a_due_review(): void
    {
        $this->post(route('pull-requests.store'));

        Queue::assertPushed(GeneratePullRequestJob::class, fn (GeneratePullRequestJob $job): bool => $job->target->topic->isSameAs(new PullRequestTopic('database', 'indexes')));
    }

    private function readyPullRequest(string $domain, string $topic): PullRequest
    {
        $pullRequest = $this->repository->create(PullRequestExamples::generated(topic: new PullRequestTopic($domain, $topic)), diff: '');
        $this->repository->markReady($pullRequest, 'groq/groq-model');

        return $pullRequest;
    }
}
