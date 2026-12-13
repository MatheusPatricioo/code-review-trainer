<?php

declare(strict_types=1);

namespace Tests\Feature\Reviews;

use App\Contracts\LlmClient;
use App\Data\AnswerKey;
use App\Data\LineRange;
use App\Data\ReviewSubmission;
use App\Data\SubmittedComment;
use App\Enums\Level;
use App\Enums\LlmTask;
use App\Enums\ReviewAction;
use App\Enums\ReviewStatus;
use App\Enums\Severity;
use App\Events\ReviewEvaluated;
use App\Exceptions\InvalidLlmResponseException;
use App\Jobs\AskFollowUpQuestionJob;
use App\Jobs\EvaluateReviewJob;
use App\Models\FollowUpQuestion;
use App\Models\PullRequest;
use App\Models\Review;
use App\Repositories\PullRequestRepository;
use App\UseCases\Reviews\AnswerConceptQuestion;
use App\UseCases\Reviews\AskFollowUpQuestion;
use App\UseCases\Reviews\EvaluateReview;
use App\UseCases\Reviews\SubmitReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class DeepDiveTest extends TestCase
{
    use RefreshDatabase;

    private const array CONCEPTS = ['idempotency key', 'at-least-once delivery', 'dead letter queue', 'retry backoff'];

    private FakeLlmClient $llmClient;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        Event::fake([ReviewEvaluated::class]);
        config(['review.deep_dive.follow_up_questions' => 2]);
        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);
    }

    public function test_a_dev_3_review_goes_to_the_deep_dive_after_the_concept_question(): void
    {
        $review = $this->answeredReview(Level::Dev3);

        $this->assertSame(ReviewStatus::AwaitingDeepDive, $review->fresh()->status);
        Queue::assertNotPushed(EvaluateReviewJob::class);
    }

    public function test_a_review_of_another_level_goes_straight_to_the_evaluation(): void
    {
        $review = $this->answeredReview(Level::Dev2);

        $this->assertSame(ReviewStatus::Evaluating, $review->fresh()->status);
    }

    public function test_the_result_page_asks_for_the_deep_dive(): void
    {
        $review = $this->answeredReview(Level::Dev3);

        $this->get(route('reviews.show', $review))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('status', 'awaiting_deep_dive')
            ->where('step.submitUrl', route('reviews.deep-dive', $review))
            ->etc());
    }

    public function test_sending_the_deep_dive_keeps_it_and_asks_for_the_first_follow_up_question(): void
    {
        $review = $this->answeredReview(Level::Dev3);

        $this->post(route('reviews.deep-dive', $review), ['text' => 'Retries make the job run twice; an idempotency key avoids a second charge.']);

        $this->assertSame(
            [ReviewStatus::AwaitingFollowUp, 'Retries make the job run twice; an idempotency key avoids a second charge.'],
            [$review->fresh()->status, $review->deepDive->text],
        );
        Queue::assertPushed(AskFollowUpQuestionJob::class);
    }

    public function test_an_empty_deep_dive_is_refused(): void
    {
        $review = $this->answeredReview(Level::Dev3);

        $this->post(route('reviews.deep-dive', $review), ['text' => ''])->assertSessionHasErrors('text');
    }

    public function test_the_follow_up_question_comes_from_the_deep_dive_task_with_my_text_and_the_expected_concepts(): void
    {
        $review = $this->reviewWithDeepDive();
        $this->llmClient->queueJsonResponse(['question' => 'E se o worker cair no meio do processamento?']);

        app(AskFollowUpQuestion::class)->execute($review->deepDive);

        $request = $this->llmClient->receivedRequests()[0];
        $this->assertSame(LlmTask::EvaluateDeepDive, $request->task);
        $this->assertStringContainsString('an idempotency key avoids a second charge', $request->userPrompt);
        $this->assertStringContainsString('dead letter queue', $request->userPrompt);
        $this->assertSame('E se o worker cair no meio do processamento?', FollowUpQuestion::query()->sole()->question);
    }

    public function test_the_result_page_shows_one_follow_up_question_at_a_time(): void
    {
        $review = $this->reviewWithDeepDive();
        $this->askQuestion($review, 'E se o worker cair no meio do processamento?');

        $this->get(route('reviews.show', $review))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('step.followUpQuestionCount', 2)
            ->where('step.pending.position', 1)
            ->where('step.pending.question', 'E se o worker cair no meio do processamento?')
            ->etc());
    }

    public function test_answering_a_question_before_the_last_asks_the_next_one(): void
    {
        $review = $this->reviewWithDeepDive();
        $question = $this->askQuestion($review, 'E se o worker cair?');
        Queue::fake();

        $this->post(route('follow-ups.answer', $question), ['answer' => 'The message goes back to the queue after the visibility timeout.']);

        $this->assertSame('The message goes back to the queue after the visibility timeout.', $question->fresh()->answer);
        Queue::assertPushed(AskFollowUpQuestionJob::class);
    }

    public function test_answering_the_last_question_sends_the_review_to_the_evaluation(): void
    {
        $review = $this->reviewWithDeepDive();
        $this->answerQuestion($this->askQuestion($review, 'E se o worker cair?'), 'It runs again.');
        $last = $this->askQuestion($review, 'E a ordem das mensagens?');
        Queue::fake();

        $this->post(route('follow-ups.answer', $last), ['answer' => 'FIFO queues keep the order per group.']);

        $this->assertSame(ReviewStatus::Evaluating, $review->fresh()->status);
        Queue::assertPushed(EvaluateReviewJob::class);
        Queue::assertNotPushed(AskFollowUpQuestionJob::class);
    }

    public function test_a_question_answered_twice_keeps_the_first_answer(): void
    {
        $review = $this->reviewWithDeepDive();
        $question = $this->askQuestion($review, 'E se o worker cair?');
        $this->post(route('follow-ups.answer', $question), ['answer' => 'First answer.']);

        $this->post(route('follow-ups.answer', $question), ['answer' => 'Second answer.']);

        $this->assertSame('First answer.', $question->fresh()->answer);
    }

    public function test_an_invalid_question_twice_keeps_the_error_and_offers_to_ask_again(): void
    {
        $review = $this->reviewWithDeepDive();
        $this->llmClient->queueResponse('not json')->queueResponse('still not json');

        app()->call([new AskFollowUpQuestionJob($review->deepDive->id), 'handle']);

        $this->get(route('reviews.show', $review))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('step.error')
            ->where('step.pending', null)
            ->where('step.askAgainUrl', route('deep-dives.ask-again', $review->deepDive))
            ->etc());
    }

    public function test_the_dev_3_evaluation_puts_the_depth_into_the_final_score(): void
    {
        $review = $this->reviewReadyForEvaluation();
        $this->queueJudgement();
        $this->queueDeepDiveJudgement(covered: self::CONCEPTS, accuracy: 10, tradeOffs: 10, followUps: [10, 10]);

        app(EvaluateReview::class)->execute($review->fresh());

        $review->refresh();
        $this->assertEquals([1.0, 10.0], [$review->depth_score, $review->final_score]);
    }

    public function test_a_shallow_deep_dive_lowers_the_final_score(): void
    {
        $review = $this->reviewReadyForEvaluation();
        $this->queueJudgement();
        $this->queueDeepDiveJudgement(covered: [], accuracy: 0, tradeOffs: 0, followUps: [0, 0]);

        app(EvaluateReview::class)->execute($review->fresh());

        $this->assertEquals([0.0, 8.0], [$review->fresh()->depth_score, $review->fresh()->final_score]);
    }

    public function test_a_concept_outside_the_expected_list_is_an_invalid_answer(): void
    {
        $review = $this->reviewReadyForEvaluation();
        $this->queueJudgement();
        $this->queueDeepDiveJudgement(covered: ['kubernetes'], accuracy: 10, tradeOffs: 10, followUps: [10, 10]);
        $this->queueDeepDiveJudgement(covered: ['kubernetes'], accuracy: 10, tradeOffs: 10, followUps: [10, 10]);

        $this->expectException(InvalidLlmResponseException::class);

        app(EvaluateReview::class)->execute($review->fresh());
    }

    public function test_the_depth_only_enters_the_score_on_dev_3(): void
    {
        $review = $this->answeredReview(Level::Dev2);
        $this->queueJudgement();

        app(EvaluateReview::class)->execute($review->fresh());

        $this->assertEquals([null, 10.0, 1], [$review->fresh()->depth_score, $review->fresh()->final_score, count($this->llmClient->receivedRequests())]);
    }

    public function test_the_result_shows_the_depth_feedback_and_each_follow_up_feedback(): void
    {
        $review = $this->reviewReadyForEvaluation();
        $this->queueJudgement();
        $this->queueDeepDiveJudgement(covered: ['idempotency key'], accuracy: 6, tradeOffs: 4, followUps: [7, 3]);
        app(EvaluateReview::class)->execute($review->fresh());

        $this->get(route('reviews.show', $review))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('result.deepDive.feedback', 'Faltou falar de dead letter queue.')
            ->where('result.deepDive.followUps.1.feedback', 'Resposta 2: confundiu ordem com prioridade.')
            ->etc());
    }

    private function answeredReview(Level $level): Review
    {
        $repository = new PullRequestRepository;
        $pullRequest = $repository->create(PullRequestExamples::generated(answerKey: $this->answerKey(), level: $level), diff: "--- a/x\n+++ b/x\n-old\n+new\n");
        $repository->markReady($pullRequest, 'groq/groq-model');

        $review = $this->submit($pullRequest);
        app(AnswerConceptQuestion::class)->execute($review, 'Because a job may run twice.');

        return $review;
    }

    private function submit(PullRequest $pullRequest): Review
    {
        return app(SubmitReview::class)->execute($pullRequest, new ReviewSubmission(
            ReviewAction::RequestChanges,
            'Fix the double charge first.',
            [new SubmittedComment(PullRequestExamples::FILE_PATH, new LineRange(6, 6), Severity::Blocker, 'A retry charges the customer twice.', 'Store the charge id.')],
            timeSpentSeconds: 211,
        ));
    }

    private function reviewWithDeepDive(): Review
    {
        $review = $this->answeredReview(Level::Dev3);
        $this->post(route('reviews.deep-dive', $review), ['text' => 'Retries make the job run twice; an idempotency key avoids a second charge.']);

        return $review->fresh();
    }

    private function reviewReadyForEvaluation(): Review
    {
        $review = $this->reviewWithDeepDive();
        $this->answerQuestion($this->askQuestion($review, 'E se o worker cair?'), 'It runs again after the timeout.');
        $this->answerQuestion($this->askQuestion($review, 'E a ordem das mensagens?'), 'A FIFO queue keeps it.');

        return $review->fresh();
    }

    private function askQuestion(Review $review, string $question): FollowUpQuestion
    {
        $this->llmClient->queueJsonResponse(['question' => $question]);
        app(AskFollowUpQuestion::class)->execute($review->fresh()->deepDive);

        return FollowUpQuestion::query()->latest('id')->firstOrFail();
    }

    private function answerQuestion(FollowUpQuestion $question, string $answer): void
    {
        $this->post(route('follow-ups.answer', $question), ['answer' => $answer]);
    }

    private function queueJudgement(): void
    {
        $this->llmClient->queueJsonResponse([
            'comments' => [['comment_index' => 0, 'explanation_correct' => true, 'quality' => 10, 'feedback' => 'Exato.']],
            'prioritization_score' => 10,
            'concept_answer' => ['score' => 10, 'feedback' => 'Boa resposta.'], 'self_explanation' => ['correct' => true, 'feedback' => 'Certo.'],
            'feedback' => 'Você achou o problema principal.',
        ]);
    }

    /**
     * @param  list<string>  $covered
     * @param  list<int>  $followUps
     */
    private function queueDeepDiveJudgement(array $covered, int $accuracy, int $tradeOffs, array $followUps): void
    {
        $this->llmClient->queueJsonResponse([
            'concepts_covered' => $covered,
            'technical_accuracy' => $accuracy,
            'trade_offs' => $tradeOffs,
            'follow_up_answers' => array_map(fn (int $score, int $index): array => [
                'position' => $index + 1,
                'score' => $score,
                'feedback' => $index === 1 ? 'Resposta 2: confundiu ordem com prioridade.' : 'Correto.',
            ], $followUps, array_keys($followUps)),
            'feedback' => 'Faltou falar de dead letter queue.',
        ]);
    }

    private function answerKey(): AnswerKey
    {
        $answerKey = PullRequestExamples::answerKeyWithOneIssue();

        return new AnswerKey($answerKey->issues, $answerKey->acceptableAlternatives, $answerKey->distractors, $answerKey->conceptQuestion, $answerKey->consequences, self::CONCEPTS);
    }
}
