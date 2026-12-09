<?php

declare(strict_types=1);

namespace Tests\Feature\Audit;

use App\Data\PullRequestTopic;
use App\Enums\AuditKind;
use App\Enums\Level;
use App\Enums\ReviewAction;
use App\Enums\ReviewStatus;
use App\Models\EvaluationAudit;
use App\Models\Review;
use App\Repositories\PullRequestRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class AuditPageTest extends TestCase
{
    use RefreshDatabase;

    private Review $databaseReview;

    private Review $securityReview;

    protected function setUp(): void
    {
        parent::setUp();

        config(['scoring.passing_score' => 7.0, 'audit.score_tolerance' => 1.0, 'audit.min_agreement' => 0.85]);
        $this->databaseReview = $this->evaluatedReview('database', Level::Dev1, score: 8.3);
        $this->securityReview = $this->evaluatedReview('security', Level::Dev2, score: 5.0);
    }

    public function test_the_audit_page_shows_the_agreement_overall_by_level_and_by_domain(): void
    {
        $this->audit($this->databaseReview, agreed: true);
        $this->audit($this->securityReview, agreed: false);

        $this->get(route('audits.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Audits/Index')
            ->where('reviewAgreement.overall.rate', '50%')
            ->where('reviewAgreement.byLevel.dev_2.rate', '0%')
            ->where('reviewAgreement.byDomain.database.rate', '100%')
            ->etc());
    }

    public function test_the_audit_page_lists_the_divergences(): void
    {
        $this->audit($this->securityReview, agreed: false, divergences: [['type' => 'score', 'original' => 5.0, 'audit' => 8.0]]);

        $this->get(route('audits.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('disagreements.0.reviewUrl', route('reviews.show', $this->securityReview))
            ->where('disagreements.0.divergences.0', ['what' => 'Nota', 'original' => '5', 'audit' => '8'])
            ->etc());
    }

    public function test_the_answer_key_agreement_is_shown_apart(): void
    {
        EvaluationAudit::query()->create([
            'kind' => AuditKind::AnswerKey, 'pull_request_id' => $this->databaseReview->pull_request_id,
            'auditor' => 'openrouter/model', 'agreed' => false, 'divergences' => [],
        ]);

        $this->get(route('audits.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('answerKeyAgreement.overall.rate', '0%')
            ->where('reviewAgreement.overall.rate', '—')
            ->etc());
    }

    public function test_the_human_sample_exports_the_reviews_without_their_original_score(): void
    {
        $response = $this->get(route('audits.export', ['sample' => 5]));

        $response->assertOk()->assertHeader('Content-Type', 'text/markdown; charset=UTF-8');
        $this->assertStringContainsString("<!-- review:{$this->databaseReview->id} -->", $response->getContent());
        $this->assertStringContainsString('Nota do auditor:', $response->getContent());
        $this->assertStringNotContainsString('8.3', $response->getContent());
        $this->assertStringNotContainsString('8,3', $response->getContent());
    }

    public function test_the_human_grades_are_imported_as_human_audits(): void
    {
        $this->post(route('audits.import'), ['markdown' => "<!-- review:{$this->databaseReview->id} -->\nNota do auditor: 8\n"])
            ->assertRedirect(route('audits.index'));

        $audit = EvaluationAudit::query()->sole();
        $this->assertSame(['human', 8.0, true, true], [$audit->auditor, $audit->score, $audit->passed, $audit->agreed]);
    }

    public function test_the_imported_human_grades_enter_the_agreement(): void
    {
        $this->post(route('audits.import'), ['markdown' => "<!-- review:{$this->securityReview->id} -->\nNota do auditor: 9\n"]);

        $this->get(route('audits.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reviewAgreement.overall.rate', '0%')
            ->etc());
    }

    public function test_a_grade_for_a_review_that_does_not_exist_is_ignored(): void
    {
        $this->post(route('audits.import'), ['markdown' => "<!-- review:999 -->\nNota do auditor: 8\n"]);

        $this->assertSame(0, EvaluationAudit::query()->count());
    }

    public function test_the_import_needs_the_text(): void
    {
        $this->post(route('audits.import'), ['markdown' => ''])->assertSessionHasErrors('markdown');
    }

    public function test_the_dashboard_warns_when_the_agreement_is_below_the_limit(): void
    {
        $this->audit($this->databaseReview, agreed: true);
        $this->audit($this->securityReview, agreed: false);

        $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('evaluationWarning', ['agreement' => 50, 'minimum' => (int) round(config('audit.min_agreement') * 100), 'auditsUrl' => route('audits.index')])
            ->etc());
    }

    public function test_the_dashboard_does_not_warn_when_the_agreement_reaches_the_limit(): void
    {
        $this->audit($this->databaseReview, agreed: true);

        $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page->where('evaluationWarning', null)->etc());
    }

    public function test_the_dashboard_does_not_warn_without_audits(): void
    {
        $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page->where('evaluationWarning', null)->etc());
    }

    /**
     * @param  list<array{type: string, original: mixed, audit: mixed}>  $divergences
     */
    private function audit(Review $review, bool $agreed, array $divergences = []): void
    {
        EvaluationAudit::query()->create([
            'kind' => AuditKind::Review,
            'review_id' => $review->id,
            'pull_request_id' => $review->pull_request_id,
            'auditor' => 'openrouter/model',
            'score' => 7.0,
            'passed' => true,
            'agreed' => $agreed,
            'divergences' => $divergences,
        ]);
    }

    private function evaluatedReview(string $domain, Level $level, float $score): Review
    {
        $repository = new PullRequestRepository;
        $pullRequest = $repository->create(PullRequestExamples::generated(topic: new PullRequestTopic($domain, 'some topic'), level: $level), diff: '');
        $repository->markReady($pullRequest, 'groq/groq-model');

        return Review::query()->create([
            'pull_request_id' => $pullRequest->id,
            'action' => ReviewAction::RequestChanges,
            'consequence' => 'Changes requested.',
            'time_spent_seconds' => 600,
            'reference_time_seconds' => 500,
            'speed_ratio' => 1.2,
            'status' => ReviewStatus::Evaluated,
            'verdict_correct' => true,
            'final_score' => $score,
            'passed' => $score >= 7.0,
            'evaluated_at' => now(),
        ]);
    }
}
