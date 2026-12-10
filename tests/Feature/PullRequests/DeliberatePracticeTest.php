<?php

declare(strict_types=1);

namespace Tests\Feature\PullRequests;

use App\Data\PullRequestTopic;
use App\Jobs\GeneratePullRequestJob;
use App\Models\PullRequest;
use App\Models\TopicProgress;
use App\Repositories\PullRequestRepository;
use App\Repositories\TrainingSettingsRepository;
use App\Services\PullRequests\WeakAreaDraw;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class DeliberatePracticeTest extends TestCase
{
    use RefreshDatabase;

    private PullRequestRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        // The example pull requests have difficulty 2.
        (new TrainingSettingsRepository)->current()->update(['difficulty' => 2]);
        $this->repository = new PullRequestRepository;
        // Without any result every area weighs the same: a draw at 0 lands on the first one, fundamentals.
        $this->app->instance(WeakAreaDraw::class, new WeakAreaDraw(unknownAreaScore: 50, randomFraction: fn (): float => 0.0));
    }

    public function test_a_ready_pull_request_of_the_drawn_area_comes_first(): void
    {
        $this->readyPullRequest('database', 'indexes');
        $fundamentals = $this->readyPullRequest('fundamentals', 'edge cases');

        $this->post(route('pull-requests.store'))->assertRedirect(route('pull-requests.show', $fundamentals));
    }

    public function test_a_ready_pull_request_of_another_area_is_used_when_the_drawn_one_has_none(): void
    {
        $database = $this->readyPullRequest('database', 'indexes');

        $this->post(route('pull-requests.store'))->assertRedirect(route('pull-requests.show', $database));
    }

    public function test_the_generated_pull_request_is_of_the_drawn_area(): void
    {
        $this->post(route('pull-requests.store'));

        Queue::assertPushed(GeneratePullRequestJob::class, fn (GeneratePullRequestJob $job): bool => $job->target->topic->domain === 'fundamentals');
    }

    public function test_a_due_review_comes_before_the_drawn_area(): void
    {
        TopicProgress::query()->create([
            'track' => 'main', 'level' => 'dev_1', 'domain' => 'database', 'topic' => 'indexes',
            'correct_count' => 0, 'wrong_count' => 1, 'average_score' => 4.0, 'mastered' => false,
            'review_step' => 0, 'next_review_at' => now()->subHour(),
        ]);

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
