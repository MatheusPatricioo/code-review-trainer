<?php

declare(strict_types=1);

namespace Tests\Feature\Jobs;

use App\Contracts\LlmClient;
use App\Data\ReviewSubmission;
use App\Enums\ReviewAction;
use App\Enums\ReviewStatus;
use App\Exceptions\LlmRequestFailedException;
use App\Jobs\EvaluateReviewJob;
use App\Jobs\Middleware\RetryWhenLlmRateLimited;
use App\Models\Review;
use App\Repositories\PullRequestRepository;
use App\UseCases\Reviews\AnswerConceptQuestion;
use App\UseCases\Reviews\SubmitReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class EvaluateReviewJobTest extends TestCase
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
        $pullRequest = $repository->create(PullRequestExamples::generated(), diff: '');
        $repository->markReady($pullRequest, 'groq/groq-model');
        $this->review = $this->app->make(SubmitReview::class)->execute($pullRequest, new ReviewSubmission(ReviewAction::RequestChanges, 'Fix it.', [], 60));
    }

    public function test_answering_the_concept_question_sends_the_review_to_evaluation(): void
    {
        $this->app->make(AnswerConceptQuestion::class)->execute($this->review, 'Because it may run twice.');

        Queue::assertPushed(EvaluateReviewJob::class, fn (EvaluateReviewJob $job): bool => $job->reviewId === $this->review->id);
    }

    public function test_it_evaluates_the_review(): void
    {
        $this->answerConceptQuestion();
        $this->llmClient->queueJsonResponse(['comments' => [], 'prioritization_score' => 8, 'concept_answer' => ['score' => 7, 'feedback' => 'Ok.'], 'self_explanation' => ['correct' => true, 'feedback' => 'Certo.'], 'feedback' => 'Ok.']);

        $this->runJob();

        $this->assertSame(ReviewStatus::Evaluated, $this->review->fresh()->status);
    }

    public function test_it_skips_a_review_that_is_not_waiting_for_evaluation(): void
    {
        $this->runJob();

        $this->assertSame([], $this->llmClient->receivedRequests());
        $this->assertSame(ReviewStatus::AwaitingConceptAnswer, $this->review->fresh()->status);
    }

    public function test_an_invalid_answer_from_the_validator_marks_the_evaluation_as_failed(): void
    {
        $this->answerConceptQuestion();
        $this->llmClient->queueResponse('not json')->queueResponse('still not json');

        $this->runJob();

        $review = $this->review->fresh();
        $this->assertSame(ReviewStatus::EvaluationFailed, $review->status);
        $this->assertNotNull($review->evaluation_error);
    }

    public function test_an_unavailable_validator_fails_the_job_so_it_runs_again_later(): void
    {
        $this->answerConceptQuestion();
        $this->llmClient->queueFailure(new LlmRequestFailedException('Groq is down.'));

        $this->expectException(LlmRequestFailedException::class);

        $this->runJob();
    }

    public function test_when_every_try_failed_the_evaluation_is_marked_as_failed(): void
    {
        $this->answerConceptQuestion();

        (new EvaluateReviewJob($this->review->id))->failed(new LlmRequestFailedException('Groq is down.'));

        $this->assertSame(ReviewStatus::EvaluationFailed, $this->review->fresh()->status);
    }

    public function test_it_goes_back_to_the_queue_when_a_free_tier_limit_is_reached(): void
    {
        $this->assertInstanceOf(RetryWhenLlmRateLimited::class, (new EvaluateReviewJob($this->review->id))->middleware()[0]);
    }

    private function answerConceptQuestion(): void
    {
        $this->app->make(AnswerConceptQuestion::class)->execute($this->review, 'Because it may run twice.');
    }

    private function runJob(): void
    {
        $this->app->call([new EvaluateReviewJob($this->review->id), 'handle']);
    }
}
