<?php

declare(strict_types=1);

namespace Tests\Feature\Commands;

use App\Models\PullRequest;
use App\Repositories\PullRequestRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class ShowPullRequestCommandTest extends TestCase
{
    use RefreshDatabase;

    private PullRequest $pullRequest;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pullRequest = (new PullRequestRepository)->create(PullRequestExamples::generated(), diff: "--- a/x\n+++ b/x\n-old\n+new\n");
    }

    public function test_it_shows_the_pull_request_and_its_diff(): void
    {
        $this->artisan('pull-requests:show', ['id' => $this->pullRequest->id])
            ->expectsOutputToContain('Charge orders in a job')
            ->expectsOutputToContain('async_concurrency / job idempotency')
            ->expectsOutputToContain('validating')
            ->expectsOutputToContain('+new')
            ->assertSuccessful();
    }

    public function test_it_hides_the_answer_key_by_default(): void
    {
        $this->artisan('pull-requests:show', ['id' => $this->pullRequest->id])
            ->doesntExpectOutputToContain('Charge is not idempotent')
            ->assertSuccessful();
    }

    public function test_it_shows_the_answer_key_when_asked(): void
    {
        $this->artisan('pull-requests:show', ['id' => $this->pullRequest->id, '--with-answer-key' => true])
            ->expectsOutputToContain('Charge is not idempotent')
            ->expectsOutputToContain(PullRequestExamples::FILE_PATH.':5-6')
            ->expectsOutputToContain('Why must a charging job be idempotent?')
            ->expectsOutputToContain('Customers charged twice.')
            ->assertSuccessful();
    }

    public function test_it_fails_clearly_for_an_unknown_pull_request(): void
    {
        $this->artisan('pull-requests:show', ['id' => 999])
            ->expectsOutputToContain('999')
            ->assertFailed();
    }
}
