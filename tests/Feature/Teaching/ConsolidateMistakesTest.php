<?php

declare(strict_types=1);

namespace Tests\Feature\Teaching;

use App\Contracts\LlmClient;
use App\Enums\LlmTask;
use App\Events\ReviewEvaluated;
use App\Exceptions\InvalidLlmResponseException;
use App\Jobs\ConsolidateMistakesJob;
use App\Models\MistakeSummary;
use App\Models\Review;
use App\UseCases\Teaching\ConsolidateMistakes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\TeachingExamples;
use Tests\TestCase;

class ConsolidateMistakesTest extends TestCase
{
    use RefreshDatabase;

    private FakeLlmClient $llmClient;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);
    }

    public function test_the_third_failed_review_in_a_row_asks_for_a_consolidated_summary(): void
    {
        $reviews = $this->failReviews(3);

        Queue::assertPushed(ConsolidateMistakesJob::class, fn (ConsolidateMistakesJob $job): bool => $job->reviewIds === $this->ids($reviews));
    }

    public function test_two_failed_reviews_in_a_row_are_not_enough(): void
    {
        $this->failReviews(2);

        Queue::assertNotPushed(ConsolidateMistakesJob::class);
    }

    public function test_a_passed_review_breaks_the_streak(): void
    {
        $this->failReviews(2);
        ReviewEvaluated::dispatch(TeachingExamples::passedReview());
        $this->failReviews(1);

        Queue::assertNotPushed(ConsolidateMistakesJob::class);
    }

    public function test_a_failure_right_after_a_consolidation_does_not_repeat_it(): void
    {
        $reviews = $this->failReviews(3);
        $this->consolidatedSummaryOf($reviews);

        $this->failReviews(1);

        Queue::assertPushed(ConsolidateMistakesJob::class, 1);
    }

    public function test_three_more_failures_after_a_consolidation_make_another(): void
    {
        $this->consolidatedSummaryOf($this->failReviews(3));

        $this->failReviews(3);

        Queue::assertPushed(ConsolidateMistakesJob::class, 2);
    }

    public function test_a_consolidation_given_up_is_tried_again_at_the_next_failure(): void
    {
        $this->failReviews(3);
        // The job gave up (invalid answers): no consolidated summary was saved.

        $this->failReviews(1);

        Queue::assertPushed(ConsolidateMistakesJob::class, 2);
    }

    public function test_the_number_of_failures_comes_from_config(): void
    {
        config(['teaching.consolidated_after_failures' => 2]);

        $this->failReviews(2);

        Queue::assertPushed(ConsolidateMistakesJob::class);
    }

    public function test_it_asks_the_summary_task_with_every_review(): void
    {
        $reviews = [TeachingExamples::failedReview(), TeachingExamples::failedReview()];
        $this->llmClient->queueJsonResponse(TeachingExamples::consolidatedPayload());

        $this->app->make(ConsolidateMistakes::class)->execute($reviews);

        $request = $this->llmClient->receivedRequests()[0];
        $this->assertSame(LlmTask::SummarizeMistake, $request->task);
        $this->assertSame(2, substr_count($request->userPrompt, 'MISSED: Charge is not idempotent'));
    }

    public function test_it_saves_a_consolidated_summary_with_the_patterns_and_the_plan(): void
    {
        $this->llmClient->queueJsonResponse(TeachingExamples::consolidatedPayload());

        $summary = $this->app->make(ConsolidateMistakes::class)->execute([TeachingExamples::failedReview()])->fresh();

        $this->assertTrue($summary->consolidated);
        $this->assertNull($summary->lesson_id);
        $this->assertSame(['Você não olha o que acontece quando a operação é repetida.'], $summary->what_went_wrong);
        $this->assertSame(['Fazer 5 exercícios de idempotência de jobs.'], $summary->exercise_plan);
    }

    public function test_the_consolidated_summary_links_to_every_review(): void
    {
        $reviews = [TeachingExamples::failedReview(), TeachingExamples::failedReview()];
        $this->llmClient->queueJsonResponse(TeachingExamples::consolidatedPayload());

        $summary = $this->app->make(ConsolidateMistakes::class)->execute($reviews);

        $this->assertEqualsCanonicalizing($this->ids($reviews), $summary->reviews()->pluck('reviews.id')->all());
    }

    public function test_reviews_of_one_topic_keep_the_topic(): void
    {
        $this->llmClient->queueJsonResponse(TeachingExamples::consolidatedPayload());

        $summary = $this->app->make(ConsolidateMistakes::class)->execute([TeachingExamples::failedReview(), TeachingExamples::failedReview()]);

        $this->assertSame(['async_concurrency', 'job idempotency'], [$summary->domain, $summary->topic]);
    }

    public function test_reviews_of_different_topics_have_no_topic(): void
    {
        $other = TeachingExamples::failedReview();
        $other->pullRequest->update(['domain' => 'database', 'topic' => 'n+1 queries']);
        $this->llmClient->queueJsonResponse(TeachingExamples::consolidatedPayload());

        $summary = $this->app->make(ConsolidateMistakes::class)->execute([TeachingExamples::failedReview(), $other->fresh()]);

        $this->assertSame([null, null], [$summary->domain, $summary->topic]);
    }

    public function test_an_invalid_answer_twice_is_an_error(): void
    {
        $this->llmClient->queueJsonResponse(['patterns' => []]);
        $this->llmClient->queueJsonResponse(['patterns' => []]);

        $this->expectException(InvalidLlmResponseException::class);

        $this->app->make(ConsolidateMistakes::class)->execute([TeachingExamples::failedReview()]);
    }

    public function test_the_job_saves_the_consolidated_summary(): void
    {
        $reviews = [TeachingExamples::failedReview(), TeachingExamples::failedReview()];
        $this->llmClient->queueJsonResponse(TeachingExamples::consolidatedPayload());

        $this->app->call([new ConsolidateMistakesJob($this->ids($reviews)), 'handle']);

        $this->assertSame(1, MistakeSummary::query()->where('consolidated', true)->count());
    }

    /**
     * @return list<Review>
     */
    private function failReviews(int $count): array
    {
        $reviews = [];

        for ($index = 0; $index < $count; $index++) {
            $reviews[] = $review = TeachingExamples::failedReview();
            ReviewEvaluated::dispatch($review);
        }

        return $reviews;
    }

    /**
     * @param  list<Review>  $reviews
     */
    private function consolidatedSummaryOf(array $reviews): void
    {
        $summary = MistakeSummary::query()->create([
            'what_went_wrong' => ['x'], 'why_it_matters' => 'y', 'what_to_know' => ['z'], 'how_to_recognize' => ['w'],
            'consolidated' => true, 'generated_by' => 'ollama/qwen',
        ]);
        $summary->reviews()->attach($this->ids($reviews));
    }

    /**
     * @param  list<Review>  $reviews
     * @return list<int>
     */
    private function ids(array $reviews): array
    {
        return array_map(fn (Review $review): int => $review->id, $reviews);
    }
}
