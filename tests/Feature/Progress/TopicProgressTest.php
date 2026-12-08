<?php

declare(strict_types=1);

namespace Tests\Feature\Progress;

use App\Events\LessonMastered;
use App\Events\ReviewEvaluated;
use App\Models\Review;
use App\Models\TopicProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Tests\Support\TeachingExamples;
use Tests\TestCase;

class TopicProgressTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        Carbon::setTestNow('2026-12-08 10:00:00');
    }

    public function test_a_passed_review_counts_as_a_correct_answer_on_its_topic(): void
    {
        ReviewEvaluated::dispatch(TeachingExamples::passedReview());

        $progress = TopicProgress::query()->sole();
        $this->assertSame(
            ['main', 'dev_1', 'async_concurrency', 'job idempotency', 1, 0, 8.5],
            [$progress->track, $progress->level, $progress->domain, $progress->topic, $progress->correct_count, $progress->wrong_count, $progress->average_score],
        );
    }

    public function test_a_failed_review_counts_as_a_wrong_answer_on_its_topic(): void
    {
        ReviewEvaluated::dispatch(TeachingExamples::failedReview());

        $progress = TopicProgress::query()->sole();
        $this->assertSame([0, 1], [$progress->correct_count, $progress->wrong_count]);
    }

    public function test_the_review_date_becomes_the_last_training_of_the_topic(): void
    {
        ReviewEvaluated::dispatch(TeachingExamples::passedReview());

        $this->assertEquals(Carbon::parse('2026-12-08 10:00:00'), TopicProgress::query()->sole()->last_trained_at);
    }

    public function test_a_second_review_of_the_same_topic_updates_the_average_score(): void
    {
        ReviewEvaluated::dispatch(TeachingExamples::passedReview());
        ReviewEvaluated::dispatch(TeachingExamples::failedReview());

        $progress = TopicProgress::query()->sole();
        $this->assertSame([1, 1, 6.25], [$progress->correct_count, $progress->wrong_count, $progress->average_score]);
    }

    public function test_the_same_topic_on_another_level_has_its_own_progress(): void
    {
        ReviewEvaluated::dispatch(TeachingExamples::passedReview());
        ReviewEvaluated::dispatch($this->reviewOnLevel('dev_2'));

        $this->assertSame(['dev_1', 'dev_2'], TopicProgress::query()->orderBy('level')->pluck('level')->all());
    }

    public function test_a_new_topic_is_not_mastered(): void
    {
        ReviewEvaluated::dispatch(TeachingExamples::passedReview());

        $this->assertFalse(TopicProgress::query()->sole()->mastered);
    }

    public function test_a_mastered_lesson_masters_its_topic(): void
    {
        $lesson = TeachingExamples::lesson(TeachingExamples::failedReview());

        LessonMastered::dispatch($lesson);

        $progress = TopicProgress::query()->sole();
        $this->assertSame(['async_concurrency', 'job idempotency', true], [$progress->domain, $progress->topic, $progress->mastered]);
    }

    public function test_passing_the_final_pull_request_of_a_lesson_masters_the_topic(): void
    {
        $lesson = TeachingExamples::lesson(TeachingExamples::failedReview());
        $finalReview = TeachingExamples::passedReview();
        $lesson->update(['final_pull_request_id' => $finalReview->pull_request_id, 'final_pull_request_round' => 1]);

        ReviewEvaluated::dispatch($finalReview);

        $this->assertTrue(TopicProgress::query()->sole()->mastered);
    }

    public function test_a_mastered_lesson_schedules_the_first_review_of_the_topic(): void
    {
        config(['progress.review_intervals_days' => [3, 7, 14, 30]]);

        LessonMastered::dispatch(TeachingExamples::lesson(TeachingExamples::failedReview()));

        $this->assertEquals(Carbon::parse('2026-12-11 10:00:00'), TopicProgress::query()->sole()->next_review_at);
    }

    public function test_passing_a_due_review_of_a_mastered_topic_schedules_the_next_interval(): void
    {
        config(['progress.review_intervals_days' => [3, 7, 14, 30]]);
        $this->masteredTopic(nextReviewAt: '2026-12-07 10:00:00');

        ReviewEvaluated::dispatch(TeachingExamples::passedReview());

        $progress = TopicProgress::query()->sole();
        $this->assertSame([true, 1, '2026-12-15 10:00:00'], [$progress->mastered, $progress->review_step, $progress->next_review_at->toDateTimeString()]);
    }

    public function test_failing_a_mastered_topic_takes_the_mastery_away_and_makes_it_due_now(): void
    {
        $this->masteredTopic(nextReviewAt: '2026-12-20 10:00:00');

        ReviewEvaluated::dispatch(TeachingExamples::failedReview());

        $progress = TopicProgress::query()->sole();
        $this->assertSame([false, '2026-12-08 10:00:00'], [$progress->mastered, $progress->next_review_at->toDateTimeString()]);
    }

    private function reviewOnLevel(string $level): Review
    {
        $review = TeachingExamples::passedReview();
        $review->pullRequest->update(['level' => $level]);

        return $review->fresh();
    }

    private function masteredTopic(string $nextReviewAt): void
    {
        TopicProgress::query()->create([
            'track' => 'main',
            'level' => 'dev_1',
            'domain' => 'async_concurrency',
            'topic' => 'job idempotency',
            'correct_count' => 1,
            'average_score' => 8.0,
            'mastered' => true,
            'next_review_at' => $nextReviewAt,
        ]);
    }
}
