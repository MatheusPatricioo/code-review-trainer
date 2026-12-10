<?php

declare(strict_types=1);

namespace Tests\Feature\PullRequests;

use App\Enums\Level;
use App\Enums\PullRequestOrigin;
use App\Enums\PullRequestScope;
use App\Enums\PullRequestStatus;
use App\Enums\Track;
use App\Models\PullRequest;
use App\Repositories\PullRequestRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class PullRequestRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private PullRequestRepository $repository;

    private PullRequest $pullRequest;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new PullRequestRepository;
        $this->pullRequest = $this->repository->create(PullRequestExamples::generated(), diff: "--- a\n+++ b\n");
    }

    public function test_a_pull_request_is_isolated_and_generated_unless_told_otherwise(): void
    {
        $this->assertSame(
            [PullRequestScope::Isolated, [], PullRequestOrigin::Generated, null],
            [$this->pullRequest->scope, $this->pullRequest->modules, $this->pullRequest->origin, $this->pullRequest->real_bug_source_id],
        );
    }

    public function test_it_saves_the_scope_and_the_modules_of_a_training_codebase_pull_request(): void
    {
        $pullRequest = $this->repository->create(PullRequestExamples::generated(scope: PullRequestScope::TrainingCodebase, modules: ['Orders', 'Payments']), diff: '');

        $this->assertSame([PullRequestScope::TrainingCodebase, ['Orders', 'Payments']], [$pullRequest->fresh()->scope, $pullRequest->fresh()->modules]);
    }

    public function test_it_saves_the_track_level_domain_topic_difficulty_and_language(): void
    {
        $saved = $this->pullRequest->fresh();

        $this->assertSame(Track::Main, $saved->track);
        $this->assertSame(Level::Dev1, $saved->level);
        $this->assertSame('async_concurrency', $saved->domain);
        $this->assertSame('job idempotency', $saved->topic);
        $this->assertSame(2, $saved->difficulty);
        $this->assertSame('php', $saved->language);
    }

    public function test_a_new_pull_request_waits_for_validation(): void
    {
        $this->assertSame(PullRequestStatus::Validating, $this->pullRequest->fresh()->status);
    }

    public function test_it_saves_the_files_the_diff_and_who_generated_it(): void
    {
        $saved = $this->pullRequest->fresh();

        $this->assertSame(PullRequestExamples::FILE_PATH, $saved->files()[0]->path);
        $this->assertSame("--- a\n+++ b\n", $saved->diff);
        $this->assertSame('gemini/gemini-model', $saved->generated_by);
    }

    public function test_it_saves_whether_the_pull_request_has_issues(): void
    {
        $this->assertTrue($this->pullRequest->fresh()->has_issues);
    }

    public function test_it_saves_the_answer_key(): void
    {
        $this->assertEquals(PullRequestExamples::answerKeyWithOneIssue(), $this->pullRequest->fresh()->answerKey());
    }

    public function test_a_validated_pull_request_is_ready(): void
    {
        $this->repository->markReady($this->pullRequest, validatedBy: 'groq/groq-model');

        $saved = $this->pullRequest->fresh();
        $this->assertSame(PullRequestStatus::Ready, $saved->status);
        $this->assertSame('groq/groq-model', $saved->validated_by);
        $this->assertNotNull($saved->validated_at);
    }

    public function test_a_rejected_pull_request_keeps_the_reason(): void
    {
        $this->repository->markRejected($this->pullRequest, validatedBy: 'groq/groq-model', reason: 'Issue issue-1 was not found.');

        $saved = $this->pullRequest->fresh();
        $this->assertSame(PullRequestStatus::Rejected, $saved->status);
        $this->assertSame('Issue issue-1 was not found.', $saved->rejection_reason);
        $this->assertNull($saved->validated_at);
    }

    public function test_the_answer_key_is_not_in_the_array_form(): void
    {
        $this->assertArrayNotHasKey('answer_key', $this->pullRequest->fresh()->toArray());
    }

    public function test_the_answer_key_is_not_in_the_json_form(): void
    {
        $this->assertStringNotContainsString('Charge is not idempotent', $this->pullRequest->fresh()->toJson());
    }
}
