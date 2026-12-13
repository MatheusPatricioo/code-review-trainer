<?php

declare(strict_types=1);

namespace Tests\Feature\Reviews;

use App\Contracts\LlmClient;
use App\Data\LineRange;
use App\Data\ReviewSubmission;
use App\Data\SubmittedComment;
use App\Enums\CommentResult;
use App\Enums\ReviewAction;
use App\Enums\ReviewStatus;
use App\Enums\Severity;
use App\Events\ReviewEvaluated;
use App\Models\Review;
use App\Repositories\PullRequestRepository;
use App\UseCases\Reviews\AnswerConceptQuestion;
use App\UseCases\Reviews\EvaluateReview;
use App\UseCases\Reviews\SubmitReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class EvaluateReviewTest extends TestCase
{
    use RefreshDatabase;

    private FakeLlmClient $llmClient;

    private Review $review;

    /** @var array<string, mixed> */
    private array $validatorAnswer;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        Event::fake([ReviewEvaluated::class]);
        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);

        $repository = new PullRequestRepository;
        $pullRequest = $repository->create(PullRequestExamples::generated(), diff: "--- a/x\n+++ b/x\n-old\n+new\n");
        $repository->markReady($pullRequest, 'groq/groq-model');
        $this->review = $this->app->make(SubmitReview::class)->execute($pullRequest, new ReviewSubmission(
            ReviewAction::RequestChanges,
            'Fix the double charge first.',
            [
                new SubmittedComment(PullRequestExamples::FILE_PATH, new LineRange(6, 6), Severity::Blocker, 'A retry charges the customer twice.', 'Store the charge id.'),
                new SubmittedComment(PullRequestExamples::FILE_PATH, new LineRange(10, 10), Severity::Nit, 'Missing blank line.', null),
            ],
            timeSpentSeconds: 211,
            selfExplanation: 'The job charges the order, but a retry charges it again, so I request changes.',
        ));
        $this->app->make(AnswerConceptQuestion::class)->execute($this->review, 'Because a job may run twice.');
        $this->validatorAnswer = [
            'comments' => [
                ['comment_index' => 0, 'explanation_correct' => true, 'quality' => 10, 'feedback' => 'Exato.'],
                ['comment_index' => 1, 'explanation_correct' => false, 'quality' => 5, 'feedback' => 'Isso é estilo.'],
            ],
            'prioritization_score' => 10,
            'concept_answer' => ['score' => 8, 'feedback' => 'Boa resposta.'],
            'self_explanation' => ['correct' => true, 'feedback' => 'Você entendeu o risco da cobrança dupla.'],
            'feedback' => 'Você achou o problema principal.',
        ];
    }

    public function test_it_saves_the_metrics_of_the_review(): void
    {
        $evaluated = $this->evaluate();

        $this->assertSame(1, $evaluated->issues_total);
        $this->assertSame(1, $evaluated->issues_found);
        $this->assertSame(1.0, $evaluated->detection_rate);
        $this->assertSame(1, $evaluated->false_positive_count);
        $this->assertTrue($evaluated->verdict_correct);
        $this->assertSame(1.0, $evaluated->severity_accuracy);
        $this->assertSame(1.0, $evaluated->noise_ratio);
        $this->assertSame(1.0, $evaluated->actionability_score);
        $this->assertSame(0.8, $evaluated->concept_answer_score);
        $this->assertNull($evaluated->depth_score);
    }

    public function test_it_saves_the_final_score_and_whether_the_review_passed(): void
    {
        $evaluated = $this->evaluate();

        // 10 - noise 0.5 (nits double with a blocker) - concept 1.5 x 0.2 - 1 false positive = 8.2
        $this->assertSame(8.2, $evaluated->final_score);
        $this->assertTrue($evaluated->passed);
    }

    public function test_it_saves_what_was_decided_about_each_comment(): void
    {
        $comments = $this->evaluate()->comments;

        $this->assertSame(CommentResult::Found, $comments[0]->result());
        $this->assertSame('issue-1', $comments[0]->matched_issue_id);
        $this->assertTrue($comments[0]->severity_correct);
        $this->assertSame(CommentResult::FalsePositive, $comments[1]->result());
        $this->assertSame('Isso é estilo.', $comments[1]->feedback);
    }

    public function test_it_saves_the_score_of_the_concept_answer(): void
    {
        $question = $this->evaluate()->conceptQuestion;

        $this->assertSame(0.8, $question->score);
        $this->assertSame('Boa resposta.', $question->feedback);
    }

    public function test_it_saves_the_judgement_of_the_self_explanation(): void
    {
        $evaluated = $this->evaluate();

        $this->assertSame(
            ['The job charges the order, but a retry charges it again, so I request changes.', true, 'Você entendeu o risco da cobrança dupla.'],
            [$evaluated->self_explanation, $evaluated->self_explanation_correct, $evaluated->self_explanation_feedback],
        );
    }

    public function test_a_right_verdict_with_a_wrong_self_explanation_does_not_pass(): void
    {
        $this->validatorAnswer['self_explanation'] = ['correct' => false, 'feedback' => 'A cobrança dupla não vem da validação.'];

        $evaluated = $this->evaluate();

        $this->assertSame([true, 8.2, false], [$evaluated->verdict_correct, $evaluated->final_score, $evaluated->passed]);
    }

    public function test_it_saves_the_feedback_and_who_evaluated(): void
    {
        $evaluated = $this->evaluate();

        $this->assertSame(ReviewStatus::Evaluated, $evaluated->status);
        $this->assertSame('Você achou o problema principal.', $evaluated->feedback);
        $this->assertNotNull($evaluated->evaluated_by);
        $this->assertNotNull($evaluated->evaluated_at);
    }

    public function test_it_announces_that_the_review_was_evaluated(): void
    {
        $this->evaluate();

        Event::assertDispatched(ReviewEvaluated::class, fn (ReviewEvaluated $event): bool => $event->review->is($this->review));
    }

    private function evaluate(): Review
    {
        $this->llmClient->queueJsonResponse($this->validatorAnswer);
        $this->app->make(EvaluateReview::class)->execute($this->review->fresh());

        return $this->review->fresh(['comments', 'conceptQuestion']);
    }
}
