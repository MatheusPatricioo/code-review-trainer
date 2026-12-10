<?php

declare(strict_types=1);

namespace Tests\Feature\Reviews;

use App\Contracts\LlmClient;
use App\Enums\ReviewStatus;
use App\Events\ReviewEvaluated;
use App\Models\PullRequest;
use App\Models\Review;
use App\Repositories\PullRequestRepository;
use App\Repositories\TrainingSettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\InspectsInertiaPages;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

/**
 * Open a pull request → comment → action → consequence → concept question → result, with the real (sync) queue.
 */
class CompleteReviewFlowTest extends TestCase
{
    use InspectsInertiaPages;
    use RefreshDatabase;

    private FakeLlmClient $llmClient;

    private PullRequest $pullRequest;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([ReviewEvaluated::class]);
        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);

        $repository = new PullRequestRepository;
        $this->pullRequest = $repository->create(PullRequestExamples::generated(), diff: "--- a/x\n+++ b/x\n-old\n+new\n");
        $repository->markReady($this->pullRequest, 'groq/groq-model');
        // The example pull request has difficulty 2.
        (new TrainingSettingsRepository)->current()->update(['difficulty' => 2]);
    }

    public function test_a_good_review_goes_from_the_pull_request_to_the_result(): void
    {
        $this->post(route('pull-requests.store'))->assertRedirect(route('pull-requests.show', $this->pullRequest));

        $this->get(route('pull-requests.show', $this->pullRequest))
            ->assertOk()
            ->assertSee('Request changes')
            ->assertDontSee('Charge is not idempotent');

        $this->post(route('reviews.store', $this->pullRequest), [
            'action' => 'request_changes',
            'general_comment' => 'The charge is not idempotent: fix it before merging.',
            'time_spent_seconds' => 180,
            'self_explanation' => 'The job charges the order, but a retry charges it again, so I request changes.',
            'confidence' => 'sure',
            'comments' => [[
                'file' => PullRequestExamples::FILE_PATH,
                'line_start' => 7,
                'line_end' => 7,
                'severity' => 'blocker',
                'body' => 'If the job is retried, the customer is charged twice.',
                'suggested_fix' => 'Store the charge id and skip when it exists.',
            ]],
        ]);
        $review = Review::query()->sole();

        $beforeEvaluation = $this->get(route('reviews.show', $review));
        $beforeEvaluation->assertInertia(fn (AssertableInertia $page) => $page
            ->where('review.consequence', 'The author adds an idempotency key.')
            ->where('step.question', 'Why must a charging job be idempotent?')
            ->etc());
        $this->assertPageDoesNotContain($beforeEvaluation, 'Charge is not idempotent');

        $this->llmClient->queueJsonResponse([
            'comments' => [['comment_index' => 0, 'explanation_correct' => true, 'quality' => 10, 'feedback' => 'Exato.']],
            'prioritization_score' => 10,
            'concept_answer' => ['score' => 10, 'feedback' => 'Perfeito.'], 'self_explanation' => ['correct' => true, 'feedback' => 'Certo.'],
            'feedback' => 'Review excelente.',
        ]);
        $this->post(route('reviews.concept-answer', $review), ['answer' => 'Queued jobs can run more than once, so a retry would charge again.']);

        $this->assertSame(ReviewStatus::Evaluated, $review->fresh()->status);
        $this->get(route('reviews.show', $review))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('result.finalScore', 10)
            ->where('result.issuesFound', 1)
            ->where('result.issuesTotal', 1)
            ->where('result.answerKey.issues.0.title', 'Charge is not idempotent')
            ->where('result.feedback', 'Review excelente.')
            ->etc());
        Event::assertDispatched(ReviewEvaluated::class);
    }
}
