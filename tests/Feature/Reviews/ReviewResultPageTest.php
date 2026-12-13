<?php

declare(strict_types=1);

namespace Tests\Feature\Reviews;

use App\Contracts\LlmClient;
use App\Data\LineRange;
use App\Data\ReviewSubmission;
use App\Data\SubmittedComment;
use App\Enums\Confidence;
use App\Enums\ReviewAction;
use App\Enums\ReviewStatus;
use App\Enums\Severity;
use App\Jobs\EvaluateReviewJob;
use App\Models\Review;
use App\Repositories\PullRequestRepository;
use App\Repositories\ReviewRepository;
use App\UseCases\Reviews\AnswerConceptQuestion;
use App\UseCases\Reviews\EvaluateReview;
use App\UseCases\Reviews\SubmitReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class ReviewResultPageTest extends TestCase
{
    use RefreshDatabase;

    private FakeLlmClient $llmClient;

    private Review $review;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);

        $repository = new PullRequestRepository;
        $pullRequest = $repository->create(PullRequestExamples::generated(), diff: "--- a/x\n+++ b/x\n-old\n+new\n");
        $repository->markReady($pullRequest, 'groq/groq-model');
        $this->review = $this->app->make(SubmitReview::class)->execute($pullRequest, new ReviewSubmission(
            ReviewAction::ApproveAndMerge,
            null,
            [new SubmittedComment(PullRequestExamples::FILE_PATH, new LineRange(9, 9), Severity::Minor, 'This brace looks odd.', null)],
            timeSpentSeconds: 317,
            selfExplanation: 'It charges the order once, so I approve.',
        ));
        $this->app->make(AnswerConceptQuestion::class)->execute($this->review, 'No idea.');
    }

    public function test_it_shows_the_score_and_the_metrics(): void
    {
        $this->evaluate();

        $this->get(route('reviews.show', $this->review))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Reviews/Show')
                ->has('result.finalScore')
                ->where('result.issuesFound', 0)
                ->where('result.issuesTotal', 1)
                ->where('result.falsePositiveCount', 1)
                ->where('result.verdictCorrect', false)
                ->etc());
    }

    public function test_it_shows_my_self_explanation_and_its_judgement(): void
    {
        $this->evaluate();

        $this->get(route('reviews.show', $this->review))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('result.selfExplanation', [
                'text' => 'It charges the order once, so I approve.',
                'correct' => false,
                'feedback' => 'Um retry cobra de novo: não dá para aprovar.',
            ])
            ->etc());
    }

    public function test_a_mistake_made_while_sure_is_highlighted(): void
    {
        $this->review->update(['confidence' => Confidence::Sure]);
        $this->evaluate();

        $this->get(route('reviews.show', $this->review))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('result.confidence', ['label' => 'Tenho certeza', 'sureMistake' => true])
            ->etc());
    }

    public function test_a_mistake_after_a_guess_is_not_highlighted(): void
    {
        $this->review->update(['confidence' => Confidence::Guessed]);
        $this->evaluate();

        $this->get(route('reviews.show', $this->review))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('result.confidence', ['label' => 'Chutei', 'sureMistake' => false])
            ->etc());
    }

    public function test_a_review_sent_before_the_confidence_existed_shows_none(): void
    {
        $this->evaluate();

        $this->get(route('reviews.show', $this->review))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('result.confidence', null)
            ->etc());
    }

    public function test_it_shows_the_action_the_answer_key_expected_next_to_my_explanation(): void
    {
        $this->evaluate();

        $this->get(route('reviews.show', $this->review))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('result.expectedActions', ['Request changes'])
            ->etc());
    }

    public function test_it_shows_my_time_and_the_reference_time(): void
    {
        $this->evaluate();

        $this->get(route('reviews.show', $this->review))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('result.timeSpent', '5 min 17 s')
            ->where('result.referenceTime', '3 min 31 s')
            ->etc());
    }

    public function test_it_reveals_the_answer_key(): void
    {
        $this->evaluate();

        $this->get(route('reviews.show', $this->review))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('result.answerKey.issues.0.title', 'Charge is not idempotent')
            ->where('result.answerKey.issues.0.explanation', 'A retry charges again.')
            ->where('result.answerKey.issues.0.fix', 'Store the charge id.')
            ->where('result.answerKey.distractors.0.text', 'The early return is intended.')
            ->where('result.answerKey.acceptableAlternatives.0.text', 'Could log the order id.')
            ->etc());
    }

    public function test_it_marks_the_lines_of_the_answer_key_issues_in_the_code(): void
    {
        $this->evaluate();

        $this->get(route('reviews.show', $this->review))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('result.files.0.path', PullRequestExamples::FILE_PATH)
            ->where('result.files.0.issueLines', [5, 6])
            ->etc());
    }

    public function test_it_marks_the_issue_i_did_not_find(): void
    {
        $this->evaluate();

        $this->get(route('reviews.show', $this->review))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('result.answerKey.issues.0.found', false)
            ->etc());
    }

    public function test_it_shows_the_feedback_of_each_comment(): void
    {
        $this->evaluate();

        $this->get(route('reviews.show', $this->review))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('result.comments.0.body', 'This brace looks odd.')
            ->where('result.comments.0.result', 'Falso positivo')
            ->where('result.comments.0.feedback', 'A chave está certa.')
            ->etc());
    }

    public function test_it_shows_the_concept_answer_with_the_expected_one(): void
    {
        $this->evaluate();

        $this->get(route('reviews.show', $this->review))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('result.conceptQuestion.answer', 'No idea.')
            ->where('result.conceptQuestion.expectedAnswer', 'Jobs can run more than once.')
            ->where('result.conceptQuestion.feedback', 'Resposta vazia.')
            ->where('result.feedback', 'Revise idempotência.')
            ->etc());
    }

    public function test_a_failed_evaluation_can_be_tried_again(): void
    {
        (new ReviewRepository)->markEvaluationFailed($this->review, 'The validator answered invalid JSON.');

        $this->get(route('reviews.show', $this->review))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('status', 'evaluation_failed')
            ->where('step.error', 'The validator answered invalid JSON.')
            ->where('step.evaluateAgainUrl', route('reviews.evaluate-again', $this->review))
            ->etc());

        $this->post(route('reviews.evaluate-again', $this->review))->assertRedirect(route('reviews.show', $this->review));

        $this->assertSame(ReviewStatus::Evaluating, $this->review->fresh()->status);
        Queue::assertPushed(EvaluateReviewJob::class, 2);
    }

    public function test_an_evaluated_review_is_not_evaluated_again(): void
    {
        $this->evaluate();

        $this->post(route('reviews.evaluate-again', $this->review));

        $this->assertSame(ReviewStatus::Evaluated, $this->review->fresh()->status);
    }

    private function evaluate(): void
    {
        $this->llmClient->queueJsonResponse([
            'comments' => [['comment_index' => 0, 'explanation_correct' => false, 'quality' => 4, 'feedback' => 'A chave está certa.']],
            'prioritization_score' => 2,
            'concept_answer' => ['score' => 0, 'feedback' => 'Resposta vazia.'],
            'self_explanation' => ['correct' => false, 'feedback' => 'Um retry cobra de novo: não dá para aprovar.'],
            'feedback' => 'Revise idempotência.',
        ]);
        $this->app->make(EvaluateReview::class)->execute($this->review->fresh());
    }
}
