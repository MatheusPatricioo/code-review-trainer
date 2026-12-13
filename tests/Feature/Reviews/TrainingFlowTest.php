<?php

declare(strict_types=1);

namespace Tests\Feature\Reviews;

use App\Contracts\LlmClient;
use App\Enums\Confidence;
use App\Enums\ReviewAction;
use App\Jobs\GeneratePullRequestJob;
use App\Models\PullRequest;
use App\Models\Review;
use App\Repositories\PullRequestRepository;
use App\Repositories\TrainingSettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\InspectsInertiaPages;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class TrainingFlowTest extends TestCase
{
    use InspectsInertiaPages;
    use RefreshDatabase;

    private FakeLlmClient $llmClient;

    private PullRequestRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        config(['review.on_demand_wait_minutes' => 10]);
        // The example pull requests have difficulty 2.
        (new TrainingSettingsRepository)->current()->update(['difficulty' => 2]);
        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);
        $this->repository = new PullRequestRepository;
    }

    public function test_asking_for_a_pull_request_opens_a_ready_one_not_reviewed_yet(): void
    {
        $ready = $this->readyPullRequest();

        $this->post(route('pull-requests.store'))->assertRedirect(route('pull-requests.show', $ready));

        Queue::assertNotPushed(GeneratePullRequestJob::class);
    }

    public function test_without_a_ready_pull_request_it_generates_one_and_shows_the_waiting_page(): void
    {
        $this->post(route('pull-requests.store'))->assertRedirect(route('pull-requests.waiting'));

        Queue::assertPushed(GeneratePullRequestJob::class, fn (GeneratePullRequestJob $job): bool => $job->target->level->value === 'dev_1');
    }

    public function test_a_pull_request_still_validating_is_not_offered(): void
    {
        $this->repository->create(PullRequestExamples::generated(), diff: '');

        $this->post(route('pull-requests.store'))->assertRedirect(route('pull-requests.waiting'));
    }

    public function test_the_waiting_page_refreshes_itself_while_nothing_is_ready(): void
    {
        $this->post(route('pull-requests.store'));

        $this->get(route('pull-requests.waiting'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('PullRequests/Waiting'));
    }

    public function test_the_waiting_page_opens_the_pull_request_once_it_is_ready(): void
    {
        $this->post(route('pull-requests.store'));
        $ready = $this->readyPullRequest();

        $this->get(route('pull-requests.waiting'))->assertRedirect(route('pull-requests.show', $ready));
    }

    public function test_the_waiting_page_gives_up_after_the_waiting_limit(): void
    {
        $this->post(route('pull-requests.store'));
        $this->travel(11)->minutes();

        $this->get(route('pull-requests.waiting'))
            ->assertRedirect(route('pull-requests.index'))
            ->assertSessionHas('error');
    }

    public function test_the_pull_request_page_shows_every_file_without_the_answer_key(): void
    {
        $ready = $this->readyPullRequest();

        $response = $this->get(route('pull-requests.show', $ready));

        $response->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->component('PullRequests/Show')
            ->where('pullRequest.files.0.path', PullRequestExamples::FILE_PATH)
            ->etc());
        $this->assertPageContains($response, '$gateway->charge($this->order);');
        $this->assertPageDoesNotContain($response, 'Charge is not idempotent');
        $this->assertPageDoesNotContain($response, 'A retry charges again.');
    }

    public function test_submitting_a_review_saves_it_and_opens_its_consequence(): void
    {
        $ready = $this->readyPullRequest();

        $response = $this->post(route('reviews.store', $ready), $this->reviewForm());

        $review = Review::query()->sole();
        $response->assertRedirect(route('reviews.show', $review));
        $this->assertSame(ReviewAction::RequestChanges, $review->action);
        $this->assertSame(95, $review->time_spent_seconds);
        $this->assertSame(PullRequestExamples::FILE_PATH, $review->comments()->sole()->file);
        $this->assertSame('The job charges the order, but a retry charges it again, so I request changes.', $review->self_explanation);
    }

    public function test_a_review_needs_the_self_explanation(): void
    {
        $this->post(route('reviews.store', $this->readyPullRequest()), $this->reviewForm(selfExplanation: '  '))
            ->assertSessionHasErrors('self_explanation');
    }

    public function test_a_review_saves_the_declared_confidence(): void
    {
        $this->post(route('reviews.store', $this->readyPullRequest()), $this->reviewForm(confidence: 'guessed'));

        $this->assertSame(Confidence::Guessed, Review::query()->sole()->confidence);
    }

    public function test_a_review_needs_the_declared_confidence(): void
    {
        $this->post(route('reviews.store', $this->readyPullRequest()), $this->reviewForm(confidence: ''))
            ->assertSessionHasErrors('confidence');
    }

    public function test_the_declared_confidence_is_one_of_the_three_options(): void
    {
        $this->post(route('reviews.store', $this->readyPullRequest()), $this->reviewForm(confidence: 'maybe'))
            ->assertSessionHasErrors('confidence');
    }

    public function test_the_self_explanation_stays_short(): void
    {
        $this->post(route('reviews.store', $this->readyPullRequest()), $this->reviewForm(selfExplanation: str_repeat('a', 501)))
            ->assertSessionHasErrors('self_explanation');
    }

    public function test_the_review_page_shows_the_consequence_without_the_answer_key(): void
    {
        $ready = $this->readyPullRequest();
        $this->post(route('reviews.store', $ready), $this->reviewForm());

        $response = $this->get(route('reviews.show', Review::query()->sole()));

        $response->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('review.consequence', 'The author adds an idempotency key.')
            ->where('result', null)
            ->etc());
        $this->assertPageDoesNotContain($response, 'Charge is not idempotent');
        $this->assertPageDoesNotContain($response, 'A retry charges again.');
        $this->assertPageDoesNotContain($response, 'Jobs can run more than once.');
    }

    public function test_the_review_page_shows_the_domain_and_the_topic_after_the_review(): void
    {
        $review = $this->submittedReview();

        $this->get(route('reviews.show', $review))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('pullRequest.domain', 'async_concurrency')
            ->where('pullRequest.topic', 'job idempotency')
            ->etc());
    }

    public function test_the_review_page_asks_the_concept_question_without_its_expected_answer(): void
    {
        $review = $this->submittedReview();

        $response = $this->get(route('reviews.show', $review));

        $response->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('status', 'awaiting_concept_answer')
            ->where('step.question', 'Why must a charging job be idempotent?')
            ->where('step.answerUrl', route('reviews.concept-answer', $review))
            ->etc());
        $this->assertPageDoesNotContain($response, 'Jobs can run more than once.');
    }

    public function test_answering_the_concept_question_starts_the_evaluation(): void
    {
        $review = $this->submittedReview();

        $this->post(route('reviews.concept-answer', $review), ['answer' => 'A retried job would charge twice.'])
            ->assertRedirect(route('reviews.show', $review));

        $this->assertSame('A retried job would charge twice.', $review->conceptQuestion()->sole()->answer);
    }

    public function test_the_concept_question_needs_an_answer(): void
    {
        $review = $this->submittedReview();

        $this->post(route('reviews.concept-answer', $review), ['answer' => '  '])->assertSessionHasErrors('answer');
    }

    public function test_while_evaluating_the_review_page_refreshes_itself_without_the_answer_key(): void
    {
        $review = $this->submittedReview();
        $this->post(route('reviews.concept-answer', $review), ['answer' => 'A retried job would charge twice.']);

        $response = $this->get(route('reviews.show', $review));

        $response->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->where('status', 'evaluating')->etc());
        $this->assertPageDoesNotContain($response, 'Charge is not idempotent');
        $this->assertPageDoesNotContain($response, 'Jobs can run more than once.');
    }

    public function test_a_reviewed_pull_request_opens_its_review(): void
    {
        $ready = $this->readyPullRequest();
        $this->post(route('reviews.store', $ready), $this->reviewForm());

        $this->get(route('pull-requests.show', $ready))->assertRedirect(route('reviews.show', Review::query()->sole()));
    }

    public function test_a_reviewed_pull_request_is_not_offered_again(): void
    {
        $ready = $this->readyPullRequest();
        $this->post(route('reviews.store', $ready), $this->reviewForm(action: 'approve_and_merge', comments: []));

        $this->post(route('pull-requests.store'))->assertRedirect(route('pull-requests.waiting'));
    }

    public function test_requesting_changes_needs_a_general_comment(): void
    {
        $ready = $this->readyPullRequest();

        $this->post(route('reviews.store', $ready), $this->reviewForm(generalComment: ''))
            ->assertSessionHasErrors('general_comment');
    }

    public function test_approving_does_not_need_a_general_comment(): void
    {
        $ready = $this->readyPullRequest();

        $this->post(route('reviews.store', $ready), $this->reviewForm(action: 'approve_and_merge', generalComment: '', comments: []))
            ->assertSessionHasNoErrors();
    }

    public function test_a_comment_on_a_file_outside_the_pull_request_is_refused(): void
    {
        $ready = $this->readyPullRequest();

        $this->post(route('reviews.store', $ready), $this->reviewForm(comments: [$this->comment(file: 'app/Unknown.php')]))
            ->assertSessionHasErrors('comments.0.file');

        $this->assertSame(0, Review::query()->count());
    }

    public function test_a_comment_after_the_last_line_of_its_file_is_refused(): void
    {
        $ready = $this->readyPullRequest();

        $this->post(route('reviews.store', $ready), $this->reviewForm(comments: [$this->comment(lineStart: 9, lineEnd: 11)]))
            ->assertSessionHasErrors('comments.0.line_end');
    }

    public function test_a_comment_ending_before_it_starts_is_refused(): void
    {
        $ready = $this->readyPullRequest();

        $this->post(route('reviews.store', $ready), $this->reviewForm(comments: [$this->comment(lineStart: 6, lineEnd: 5)]))
            ->assertSessionHasErrors('comments.0.line_end');
    }

    public function test_a_comment_needs_a_known_severity(): void
    {
        $ready = $this->readyPullRequest();

        $this->post(route('reviews.store', $ready), $this->reviewForm(comments: [$this->comment(severity: 'critical')]))
            ->assertSessionHasErrors('comments.0.severity');
    }

    private function submittedReview(): Review
    {
        $this->post(route('reviews.store', $this->readyPullRequest()), $this->reviewForm());

        return Review::query()->sole();
    }

    /**
     * @param  list<array<string, mixed>>|null  $comments
     * @return array<string, mixed>
     */
    private function reviewForm(
        string $action = 'request_changes',
        string $generalComment = 'Fix the double charge first.',
        ?array $comments = null,
        string $selfExplanation = 'The job charges the order, but a retry charges it again, so I request changes.',
        string $confidence = 'sure',
    ): array {
        return [
            'action' => $action,
            'general_comment' => $generalComment,
            'time_spent_seconds' => 95,
            'self_explanation' => $selfExplanation,
            'confidence' => $confidence,
            'comments' => $comments ?? [$this->comment()],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function comment(string $file = PullRequestExamples::FILE_PATH, int $lineStart = 6, ?int $lineEnd = null, string $severity = 'blocker'): array
    {
        return [
            'file' => $file,
            'line_start' => $lineStart,
            'line_end' => $lineEnd ?? $lineStart,
            'severity' => $severity,
            'body' => 'A retry charges the customer again.',
            'suggested_fix' => 'Store the charge id.',
        ];
    }

    private function readyPullRequest(): PullRequest
    {
        $pullRequest = $this->repository->create(PullRequestExamples::generated(), diff: '');
        $this->repository->markReady($pullRequest, 'groq/groq-model');

        return $pullRequest;
    }
}
