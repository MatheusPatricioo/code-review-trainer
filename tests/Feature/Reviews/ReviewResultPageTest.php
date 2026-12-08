<?php

declare(strict_types=1);

namespace Tests\Feature\Reviews;

use App\Contracts\LlmClient;
use App\Data\LineRange;
use App\Data\ReviewSubmission;
use App\Data\SubmittedComment;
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
        ));
        $this->app->make(AnswerConceptQuestion::class)->execute($this->review, 'No idea.');
    }

    public function test_it_shows_the_score_and_the_metrics(): void
    {
        $this->evaluate();

        $this->get(route('reviews.show', $this->review))
            ->assertOk()
            ->assertSee('Nota')
            ->assertSee('Problemas encontrados: 0 de 1')
            ->assertSee('Falsos positivos: 1')
            ->assertSee('Veredito errado');
    }

    public function test_it_shows_my_time_and_the_reference_time(): void
    {
        $this->evaluate();

        $this->get(route('reviews.show', $this->review))->assertSee('Você levou 5 min 17 s; a referência é 3 min 31 s');
    }

    public function test_it_reveals_the_answer_key(): void
    {
        $this->evaluate();

        $this->get(route('reviews.show', $this->review))
            ->assertSee('Charge is not idempotent')
            ->assertSee('A retry charges again.')
            ->assertSee('Store the charge id.')
            ->assertSee('The early return is intended.')
            ->assertSee('Could log the order id.');
    }

    public function test_it_marks_the_issue_i_did_not_find(): void
    {
        $this->evaluate();

        $this->get(route('reviews.show', $this->review))->assertSee('Não encontrado');
    }

    public function test_it_shows_the_feedback_of_each_comment(): void
    {
        $this->evaluate();

        $this->get(route('reviews.show', $this->review))
            ->assertSee('This brace looks odd.')
            ->assertSee('Falso positivo')
            ->assertSee('A chave está certa.');
    }

    public function test_it_shows_the_concept_answer_with_the_expected_one(): void
    {
        $this->evaluate();

        $this->get(route('reviews.show', $this->review))
            ->assertSee('No idea.')
            ->assertSee('Jobs can run more than once.')
            ->assertSee('Resposta vazia.')
            ->assertSee('Revise idempotência.');
    }

    public function test_a_failed_evaluation_can_be_tried_again(): void
    {
        (new ReviewRepository)->markEvaluationFailed($this->review, 'The validator answered invalid JSON.');

        $this->get(route('reviews.show', $this->review))
            ->assertSee('A avaliação falhou')
            ->assertSee(route('reviews.evaluate-again', $this->review));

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
            'feedback' => 'Revise idempotência.',
        ]);
        $this->app->make(EvaluateReview::class)->execute($this->review->fresh());
    }
}
