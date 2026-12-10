<?php

declare(strict_types=1);

namespace Tests\Feature\Progress;

use App\Enums\Confidence;
use App\Events\LessonMastered;
use App\Events\ReviewEvaluated;
use App\Models\Review;
use App\Models\TopicProgress;
use App\Models\TopicReviewEvent;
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

    public function test_a_failed_review_brings_the_topic_back_the_next_day(): void
    {
        ReviewEvaluated::dispatch(TeachingExamples::failedReview());

        $progress = TopicProgress::query()->sole();
        $this->assertSame([0, '2026-12-09 10:00:00'], [$progress->review_step, $progress->next_review_at->toDateTimeString()]);
    }

    public function test_a_review_failed_while_sure_brings_the_topic_back_on_the_next_pull_request(): void
    {
        ReviewEvaluated::dispatch(TeachingExamples::failedReview(['confidence' => Confidence::Sure]));

        $progress = TopicProgress::query()->sole();
        $this->assertSame([0, '2026-12-08 10:00:00'], [$progress->review_step, $progress->next_review_at->toDateTimeString()]);
    }

    public function test_a_mastered_lesson_keeps_the_review_schedule_of_the_topic(): void
    {
        $this->topic(mastered: false, nextReviewAt: '2026-12-09 10:00:00');

        LessonMastered::dispatch(TeachingExamples::lesson(TeachingExamples::failedReview()));

        $progress = TopicProgress::query()->sole();
        $this->assertSame([true, '2026-12-09 10:00:00'], [$progress->mastered, $progress->next_review_at->toDateTimeString()]);
    }

    public function test_passing_a_due_review_schedules_the_next_interval(): void
    {
        $this->topic(mastered: true, nextReviewAt: '2026-12-07 10:00:00');

        ReviewEvaluated::dispatch(TeachingExamples::passedReview());

        $progress = TopicProgress::query()->sole();
        $this->assertSame([true, 1, '2026-12-11 10:00:00'], [$progress->mastered, $progress->review_step, $progress->next_review_at->toDateTimeString()]);
    }

    public function test_failing_a_mastered_topic_takes_the_mastery_away_and_brings_it_back_the_next_day(): void
    {
        $this->topic(mastered: true, nextReviewAt: '2026-12-20 10:00:00');

        ReviewEvaluated::dispatch(TeachingExamples::failedReview());

        $progress = TopicProgress::query()->sole();
        $this->assertSame([false, '2026-12-09 10:00:00'], [$progress->mastered, $progress->next_review_at->toDateTimeString()]);
    }

    public function test_a_review_records_the_spaced_repetition_step_in_the_topic_history(): void
    {
        $this->topic(mastered: false, nextReviewAt: '2026-12-07 10:00:00');
        $review = TeachingExamples::passedReview();

        ReviewEvaluated::dispatch($review);

        $event = TopicReviewEvent::query()->sole();
        $this->assertSame(
            [TopicProgress::query()->sole()->id, $review->id, true, true, 1, '2026-12-11 10:00:00'],
            [$event->topic_progress_id, $event->review_id, $event->passed, $event->was_due, $event->review_step, $event->next_review_at->toDateTimeString()],
        );
    }

    public function test_a_review_before_it_is_due_is_recorded_as_not_due(): void
    {
        $this->topic(mastered: false, nextReviewAt: '2026-12-10 10:00:00');

        ReviewEvaluated::dispatch(TeachingExamples::passedReview());

        $this->assertFalse(TopicReviewEvent::query()->sole()->was_due);
    }

    private function reviewOnLevel(string $level): Review
    {
        $review = TeachingExamples::passedReview();
        $review->pullRequest->update(['level' => $level]);

        return $review->fresh();
    }

    private function topic(bool $mastered, string $nextReviewAt): void
    {
        TopicProgress::query()->create([
            'track' => 'main',
            'level' => 'dev_1',
            'domain' => 'async_concurrency',
            'topic' => 'job idempotency',
            'correct_count' => 1,
            'average_score' => 8.0,
            'mastered' => $mastered,
            'next_review_at' => $nextReviewAt,
        ]);
    }
}
