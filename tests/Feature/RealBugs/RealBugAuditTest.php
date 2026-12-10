<?php

declare(strict_types=1);

namespace Tests\Feature\RealBugs;

use App\Contracts\LlmClient;
use App\Enums\AuditKind;
use App\Enums\PullRequestOrigin;
use App\Models\EvaluationAudit;
use App\Models\PullRequest;
use App\Models\RealBugSource;
use App\Repositories\PullRequestRepository;
use App\UseCases\Audit\AuditAnswerKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class RealBugAuditTest extends TestCase
{
    use RefreshDatabase;

    private FakeLlmClient $llmClient;

    private PullRequest $pullRequest;

    private string $issueId;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'llm.tasks.generate_pull_request' => ['provider' => 'gemini', 'model' => 'gemini-model'],
            'llm.tasks.judge_review_explanations' => ['provider' => 'groq', 'model' => 'groq-model'],
            'llm.tasks.audit_evaluation' => ['provider' => 'openrouter', 'model' => 'openrouter-model'],
        ]);
        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);

        $source = RealBugSource::query()->create([
            'url' => 'https://github.com/advisories/GHSA-aaaa-bbbb-cccc', 'project' => 'some/shop', 'license' => 'MIT',
            'content' => 'ORIGINAL-FIX: store the charge id so a retried job does not charge again.',
            'pattern_summary' => 'A retried job charged again.', 'domain' => 'async_concurrency', 'topic' => 'job idempotency',
        ]);
        $repository = new PullRequestRepository;
        $this->pullRequest = $repository->create(PullRequestExamples::generated(), diff: '');
        $this->pullRequest->update(['origin' => PullRequestOrigin::RealBug, 'real_bug_source_id' => $source->id]);
        $repository->markReady($this->pullRequest, 'groq/groq-model');
        $this->issueId = $this->pullRequest->answerKey()->issues[0]->id;
    }

    public function test_the_auditor_gets_the_original_fix_as_the_known_truth(): void
    {
        $this->auditorAnswers(matchesOriginalBug: true);

        app(AuditAnswerKey::class)->execute($this->pullRequest);

        $this->assertStringContainsString('ORIGINAL-FIX: store the charge id', $this->llmClient->receivedRequests()[0]->userPrompt);
    }

    public function test_an_answer_key_that_matches_the_original_bug_agrees(): void
    {
        $this->auditorAnswers(matchesOriginalBug: true);

        app(AuditAnswerKey::class)->execute($this->pullRequest);

        $this->assertTrue(EvaluationAudit::query()->sole()->agreed);
    }

    public function test_an_answer_key_that_misses_the_original_bug_does_not_agree(): void
    {
        $this->auditorAnswers(matchesOriginalBug: false);

        app(AuditAnswerKey::class)->execute($this->pullRequest);

        $audit = EvaluationAudit::query()->sole();
        $this->assertFalse($audit->agreed);
        $this->assertSame('original_bug_mismatch', $audit->divergences[0]['type']);
    }

    public function test_the_audit_page_shows_the_agreement_of_real_bugs_apart(): void
    {
        $generated = (new PullRequestRepository)->create(PullRequestExamples::generated(), diff: '');
        EvaluationAudit::query()->create(['kind' => AuditKind::AnswerKey, 'pull_request_id' => $generated->id, 'auditor' => 'openrouter/model', 'agreed' => false, 'divergences' => []]);
        EvaluationAudit::query()->create(['kind' => AuditKind::AnswerKey, 'pull_request_id' => $this->pullRequest->id, 'auditor' => 'openrouter/model', 'agreed' => true, 'divergences' => []]);

        $this->get(route('audits.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('realBugAgreement.overall', ['rate' => '100%', 'count' => 1])
            ->where('answerKeyAgreement.overall.count', 2)
            ->etc());
    }

    private function auditorAnswers(bool $matchesOriginalBug): void
    {
        $this->llmClient->queueJsonResponse([
            'issues' => [['id' => $this->issueId, 'exists' => true, 'explanation_correct' => true, 'notes' => '']],
            'unlisted_problem' => '',
            'matches_original_bug' => $matchesOriginalBug,
            'original_bug_notes' => $matchesOriginalBug ? '' : 'The answer key is about another bug.',
        ]);
    }
}
