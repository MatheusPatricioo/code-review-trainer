<?php

declare(strict_types=1);

namespace Tests\Feature\Levels;

use App\Data\PullRequestTopic;
use App\Jobs\GeneratePullRequestJob;
use App\Models\PullRequest;
use App\Repositories\PullRequestRepository;
use App\Repositories\TrainingSettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class FocusAndDifficultyTest extends TestCase
{
    use RefreshDatabase;

    private PullRequestRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        config(['progress.weak_topic_chance' => 0.0]);
        $this->repository = new PullRequestRepository;
        (new TrainingSettingsRepository)->current()->update(['levels' => ['main' => 'dev_1'], 'difficulty' => 3, 'focus_domains' => []]);
    }

    public function test_the_training_reuses_only_a_pull_request_of_the_current_difficulty(): void
    {
        $this->readyPullRequest('database', 'indexes', difficulty: 2);
        $sameDifficulty = $this->readyPullRequest('database', 'locks', difficulty: 3);

        $this->post(route('pull-requests.store'))->assertRedirect(route('pull-requests.show', $sameDifficulty));
    }

    public function test_the_generated_pull_request_has_the_current_difficulty(): void
    {
        $this->post(route('pull-requests.store'));

        Queue::assertPushed(GeneratePullRequestJob::class, fn (GeneratePullRequestJob $job): bool => $job->target->difficulty === 3);
    }

    public function test_the_focus_mode_does_not_reuse_a_pull_request_of_another_domain(): void
    {
        $this->focusOn(['security']);
        $this->readyPullRequest('database', 'indexes', difficulty: 3);

        $this->post(route('pull-requests.store'))->assertRedirect(route('pull-requests.waiting'));
    }

    public function test_the_focus_mode_reuses_a_pull_request_of_a_focus_domain(): void
    {
        $this->focusOn(['security', 'ci_cd']);
        $this->readyPullRequest('database', 'indexes', difficulty: 3);
        $focused = $this->readyPullRequest('ci_cd', 'secrets in logs', difficulty: 3);

        $this->post(route('pull-requests.store'))->assertRedirect(route('pull-requests.show', $focused));
    }

    public function test_the_focus_mode_generates_only_in_a_focus_domain(): void
    {
        $this->focusOn(['security']);

        $this->post(route('pull-requests.store'));

        Queue::assertPushed(GeneratePullRequestJob::class, fn (GeneratePullRequestJob $job): bool => $job->target->topic->domain === 'security');
    }

    /**
     * @param  list<string>  $domains
     */
    private function focusOn(array $domains): void
    {
        (new TrainingSettingsRepository)->current()->update(['focus_domains' => $domains]);
    }

    private function readyPullRequest(string $domain, string $topic, int $difficulty): PullRequest
    {
        $pullRequest = $this->repository->create(PullRequestExamples::generated(topic: new PullRequestTopic($domain, $topic)), diff: '');
        $pullRequest->update(['difficulty' => $difficulty]);
        $this->repository->markReady($pullRequest, 'groq/groq-model');

        return $pullRequest;
    }
}
