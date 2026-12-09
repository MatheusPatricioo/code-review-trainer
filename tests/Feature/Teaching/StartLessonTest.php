<?php

declare(strict_types=1);

namespace Tests\Feature\Teaching;

use App\Enums\LessonStatus;
use App\Events\ReviewEvaluated;
use App\Models\Lesson;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\TeachingExamples;
use Tests\TestCase;

class StartLessonTest extends TestCase
{
    use RefreshDatabase;

    private Review $failedReview;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->failedReview = TeachingExamples::failedReview();
    }

    public function test_a_failed_review_is_marked_as_needing_a_lesson(): void
    {
        ReviewEvaluated::dispatch($this->failedReview);

        $this->assertTrue($this->failedReview->fresh()->needs_lesson);
    }

    public function test_a_passed_review_does_not_need_a_lesson(): void
    {
        $passedReview = TeachingExamples::passedReview();

        ReviewEvaluated::dispatch($passedReview);

        $this->assertFalse($passedReview->fresh()->needs_lesson);
    }

    public function test_the_failed_review_of_a_final_pull_request_does_not_start_another_lesson(): void
    {
        $lesson = TeachingExamples::lesson(TeachingExamples::failedReview());
        $lesson->update(['final_pull_request_id' => $this->failedReview->pull_request_id]);

        ReviewEvaluated::dispatch($this->failedReview);

        $this->assertFalse($this->failedReview->fresh()->needs_lesson);
    }

    public function test_the_result_of_a_failed_review_leads_to_the_teaching_mode(): void
    {
        ReviewEvaluated::dispatch($this->failedReview);

        $this->get(route('reviews.show', $this->failedReview))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('result.nextStep', ['kind' => 'lesson', 'url' => route('lessons.start', $this->failedReview)])
            ->etc());
    }

    public function test_the_result_of_a_passed_review_goes_on_to_the_next_pull_request(): void
    {
        $passedReview = TeachingExamples::passedReview();
        ReviewEvaluated::dispatch($passedReview);

        $this->get(route('reviews.show', $passedReview))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('result.nextStep', ['kind' => 'next_pull_request', 'url' => route('pull-requests.store')])
            ->etc());
    }

    public function test_starting_the_lesson_takes_the_topic_and_difficulty_of_the_failed_pull_request(): void
    {
        ReviewEvaluated::dispatch($this->failedReview);

        $this->post(route('lessons.start', $this->failedReview));

        $lesson = Lesson::query()->sole();
        $this->assertSame(['main', 'dev_1', 'async_concurrency', 'job idempotency', 2, LessonStatus::InProgress, 1],
            [$lesson->track, $lesson->level, $lesson->domain, $lesson->topic, $lesson->difficulty, $lesson->status, $lesson->round]);
    }

    public function test_starting_the_lesson_opens_it(): void
    {
        ReviewEvaluated::dispatch($this->failedReview);

        $this->post(route('lessons.start', $this->failedReview))
            ->assertRedirect(route('lessons.show', Lesson::query()->sole()));
    }

    public function test_once_started_the_review_no_longer_waits_for_a_lesson(): void
    {
        ReviewEvaluated::dispatch($this->failedReview);

        $this->post(route('lessons.start', $this->failedReview));

        $this->assertFalse($this->failedReview->fresh()->needs_lesson);
    }

    public function test_starting_twice_keeps_one_lesson(): void
    {
        ReviewEvaluated::dispatch($this->failedReview);

        $this->post(route('lessons.start', $this->failedReview));
        $this->post(route('lessons.start', $this->failedReview));

        $this->assertSame(1, Lesson::query()->count());
    }

    public function test_a_passed_review_cannot_start_a_lesson(): void
    {
        $passedReview = TeachingExamples::passedReview();

        $this->post(route('lessons.start', $passedReview))->assertRedirect(route('reviews.show', $passedReview));

        $this->assertSame(0, Lesson::query()->count());
    }

    public function test_the_lesson_page_shows_the_topic(): void
    {
        ReviewEvaluated::dispatch($this->failedReview);
        $this->post(route('lessons.start', $this->failedReview));

        $this->get(route('lessons.show', Lesson::query()->sole()))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('lesson.topic', 'job idempotency')
            ->etc());
    }

    public function test_the_next_pull_request_waits_while_a_failed_review_needs_its_lesson(): void
    {
        ReviewEvaluated::dispatch($this->failedReview);

        $this->post(route('pull-requests.store'))->assertRedirect(route('lessons.show', Lesson::query()->sole()));
    }

    public function test_the_next_pull_request_waits_while_a_lesson_is_in_progress(): void
    {
        $lesson = TeachingExamples::lesson($this->failedReview);

        $this->post(route('pull-requests.store'))->assertRedirect(route('lessons.show', $lesson));
    }

    public function test_after_mastering_the_lesson_the_training_goes_on(): void
    {
        TeachingExamples::lesson($this->failedReview, ['status' => LessonStatus::Mastered]);

        $this->post(route('pull-requests.store'))->assertRedirect(route('pull-requests.waiting'));
    }
}
