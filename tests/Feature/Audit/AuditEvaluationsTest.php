<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Contracts\LlmClient;
use App\Enums\AuditKind;
use App\Enums\LlmTask;
use App\Enums\ReviewAction;
use App\Enums\ReviewStatus;
use App\Enums\Severity;
use App\Exceptions\SameModelValidationException;
use App\Jobs\AuditAnswerKeyJob;
use App\Jobs\AuditReviewJob;
use App\Models\EvaluationAudit;
use App\Models\PullRequest;
use App\Models\Review;
use App\Models\ReviewComment;
use App\Repositories\PullRequestRepository;
use App\Services\Llm\LlmModelResolver;
use App\UseCases\Audit\AuditAnswerKey;
use App\UseCases\Audit\AuditReview;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class AuditEvaluationsTest extends TestCase
{
    use RefreshDatabase;

    private FakeLlmClient $llmClient;

    private PullRequest $pullRequest;

    private Review $review;

    private string $issueId;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        config([
            'scoring.passing_score' => 7.0,
            'audit.score_tolerance' => 1.0,
            'llm.tasks.generate_pull_request' => ['provider' => 'gemini', 'model' => 'gemini-model'],
            'llm.tasks.judge_review_explanations' => ['provider' => 'groq', 'model' => 'groq-model'],
            'llm.tasks.audit_evaluation' => ['provider' => 'openrouter', 'model' => 'openrouter-model'],
        ]);
        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);

        $repository = new PullRequestRepository;
        $this->pullRequest = $repository->create(PullRequestExamples::generated(), diff: '');
        $repository->markReady($this->pullRequest, 'groq/groq-model');
        $this->issueId = $this->pullRequest->answerKey()->issues[0]->id;

        $this->review = Review::query()->create([
            'pull_request_id' => $this->pullRequest->id,
            'action' => ReviewAction::RequestChanges,
            'general_comment' => 'The job charges twice on retry.',
            'consequence' => 'Changes requested.',
            'time_spent_seconds' => 600,
            'reference_time_seconds' => 500,
            'speed_ratio' => 1.2,
            'status' => ReviewStatus::Evaluated,
            'verdict_correct' => true,
            'final_score' => 8.3,
            'passed' => true,
            'feedback' => 'ORIGINAL-FEEDBACK-TEXT',
            'evaluated_at' => now(),
        ]);
        ReviewComment::query()->create([
            'review_id' => $this->review->id,
            'position' => 0,
            'file' => PullRequestExamples::FILE_PATH,
            'line_start' => 7,
            'line_end' => 7,
            'severity' => Severity::Blocker,
            'body' => 'Not idempotent: a retry charges the customer again.',
            'matched_issue_id' => $this->issueId,
            'explanation_correct' => true,
            'is_false_positive' => false,
            'feedback' => 'ORIGINAL-COMMENT-FEEDBACK',
        ]);
    }

    public function test_the_review_audit_uses_the_independent_validator(): void
    {
        $this->auditorAnswers(score: 8.0);

        $this->auditReview();

        $this->assertSame(LlmTask::AuditEvaluation, $this->llmClient->receivedRequests()[0]->task);
    }

    public function test_the_review_audit_does_not_send_the_original_score_or_feedback(): void
    {
        $this->auditorAnswers(score: 8.0);

        $this->auditReview();

        $userPrompt = $this->llmClient->receivedRequests()[0]->userPrompt;
        $this->assertStringContainsString('Not idempotent: a retry charges the customer again.', $userPrompt);
        $this->assertStringNotContainsString('8.3', $userPrompt);
        $this->assertStringNotContainsString('ORIGINAL-FEEDBACK-TEXT', $userPrompt);
        $this->assertStringNotContainsString('ORIGINAL-COMMENT-FEEDBACK', $userPrompt);
        $this->assertStringNotContainsString('explanation_correct', $userPrompt);
        $this->assertStringNotContainsString('false_positive', $userPrompt);
    }

    public function test_an_audit_with_a_close_score_and_the_same_decision_agrees(): void
    {
        $this->auditorAnswers(score: 8.0);

        $this->auditReview();

        $audit = EvaluationAudit::query()->sole();
        $this->assertSame([AuditKind::Review, 8.0, true, true], [$audit->kind, $audit->score, $audit->passed, $audit->agreed]);
    }

    public function test_an_audit_with_another_decision_does_not_agree_and_keeps_the_divergences(): void
    {
        $this->auditorAnswers(score: 5.0, foundIssueIds: []);

        $this->auditReview();

        $audit = EvaluationAudit::query()->sole();
        $this->assertFalse($audit->agreed);
        $this->assertContainsEquals(['type' => 'issues_found', 'original' => [$this->issueId], 'audit' => []], $audit->divergences);
    }

    public function test_the_audit_records_the_validator_model(): void
    {
        $this->auditorAnswers(score: 8.0);

        $this->auditReview();

        $this->assertStringStartsWith('openrouter/', EvaluationAudit::query()->sole()->auditor);
    }

    public function test_the_audit_refuses_to_run_on_the_model_that_judged_the_review(): void
    {
        config(['llm.tasks.audit_evaluation' => config('llm.tasks.judge_review_explanations')]);
        $this->app->forgetInstance(LlmModelResolver::class);

        $this->expectException(SameModelValidationException::class);

        $this->auditReview();
    }

    public function test_the_answer_key_audit_sends_the_answer_key_to_the_validator(): void
    {
        $this->answerKeyAuditorAnswers(exists: true);

        $this->app->make(AuditAnswerKey::class)->execute($this->pullRequest);

        $request = $this->llmClient->receivedRequests()[0];
        $this->assertSame(LlmTask::AuditEvaluation, $request->task);
        $this->assertStringContainsString($this->issueId, $request->userPrompt);
    }

    public function test_a_confirmed_answer_key_agrees(): void
    {
        $this->answerKeyAuditorAnswers(exists: true);

        $this->app->make(AuditAnswerKey::class)->execute($this->pullRequest);

        $audit = EvaluationAudit::query()->sole();
        $this->assertSame([AuditKind::AnswerKey, null, true], [$audit->kind, $audit->review_id, $audit->agreed]);
    }

    public function test_an_answer_key_with_an_issue_that_does_not_exist_does_not_agree(): void
    {
        $this->answerKeyAuditorAnswers(exists: false);

        $this->app->make(AuditAnswerKey::class)->execute($this->pullRequest);

        $this->assertFalse(EvaluationAudit::query()->sole()->agreed);
    }

    public function test_the_command_queues_a_sample_of_reviews_and_answer_keys(): void
    {
        $this->artisan('audit:evaluations', ['--sample' => 20, '--answer-keys' => 5])->assertSuccessful();

        Queue::assertPushed(AuditReviewJob::class, fn (AuditReviewJob $job): bool => $job->reviewId === $this->review->id);
        Queue::assertPushed(AuditAnswerKeyJob::class, fn (AuditAnswerKeyJob $job): bool => $job->pullRequestId === $this->pullRequest->id);
    }

    public function test_the_command_skips_reviews_already_audited_by_the_validator(): void
    {
        $this->auditorAnswers(score: 8.0);
        $this->auditReview();

        $this->artisan('audit:evaluations', ['--sample' => 20, '--answer-keys' => 0])->assertSuccessful();

        Queue::assertNotPushed(AuditReviewJob::class);
    }

    public function test_the_command_refuses_a_sample_below_one(): void
    {
        $this->artisan('audit:evaluations', ['--sample' => 0])->assertFailed();
    }

    public function test_the_review_audit_job_runs_the_audit(): void
    {
        $this->auditorAnswers(score: 8.0);

        $this->app->call([new AuditReviewJob($this->review->id), 'handle']);

        $this->assertSame(1, EvaluationAudit::query()->count());
    }

    public function test_an_invalid_audit_answer_creates_no_audit(): void
    {
        $this->llmClient->queueJsonResponse(['score' => 99]);
        $this->llmClient->queueJsonResponse(['score' => 99]);

        $this->app->call([new AuditReviewJob($this->review->id), 'handle']);

        $this->assertSame(0, EvaluationAudit::query()->count());
    }

    public function test_the_answer_key_audit_job_runs_the_audit(): void
    {
        $this->answerKeyAuditorAnswers(exists: true);

        $this->app->call([new AuditAnswerKeyJob($this->pullRequest->id), 'handle']);

        $this->assertSame(1, EvaluationAudit::query()->count());
    }

    public function test_the_audit_runs_every_week(): void
    {
        $events = array_values(array_filter(
            $this->app->make(Schedule::class)->events(),
            fn (Event $event): bool => str_contains((string) $event->command, 'audit:evaluations'),
        ));

        $this->assertSame(['0 6 * * 0'], array_map(fn (Event $event): string => $event->expression, $events));
    }

    private function auditReview(): void
    {
        $this->app->make(AuditReview::class)->execute($this->review);
    }

    /**
     * @param  list<string>|null  $foundIssueIds
     */
    private function auditorAnswers(float $score, ?array $foundIssueIds = null): void
    {
        $this->llmClient->queueJsonResponse([
            'found_issue_ids' => $foundIssueIds ?? [$this->issueId],
            'false_positive_comment_indexes' => [],
            'verdict_correct' => true,
            'score' => $score,
            'notes' => 'Found the main issue.',
        ]);
    }

    private function answerKeyAuditorAnswers(bool $exists): void
    {
        $this->llmClient->queueJsonResponse([
            'issues' => [['id' => $this->issueId, 'exists' => $exists, 'explanation_correct' => $exists, 'notes' => 'Checked.']],
            'unlisted_problem' => '',
        ]);
    }
}
