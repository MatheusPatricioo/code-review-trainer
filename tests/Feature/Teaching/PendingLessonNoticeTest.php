<?php

declare(strict_types=1);

namespace Tests\Feature\Teaching;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\TeachingExamples;
use Tests\TestCase;

class PendingLessonNoticeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_no_notice_without_a_pending_lesson(): void
    {
        $this->get(route('home'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('pendingLesson', null)
            ->etc());
    }

    public function test_a_lesson_in_progress_is_announced_with_its_link(): void
    {
        $lesson = TeachingExamples::lesson(TeachingExamples::failedReview(['needs_lesson' => false]));

        $this->get(route('home'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('pendingLesson', ['topic' => 'job idempotency', 'url' => route('lessons.show', $lesson), 'started' => true])
            ->etc());
    }

    public function test_a_failed_review_still_waiting_for_its_lesson_points_to_its_result(): void
    {
        $review = TeachingExamples::failedReview(['needs_lesson' => true]);

        $this->get(route('pull-requests.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('pendingLesson.url', route('reviews.show', $review))
            ->where('pendingLesson.started', false)
            ->etc());
    }

    public function test_looking_at_the_notice_does_not_start_the_lesson(): void
    {
        TeachingExamples::failedReview(['needs_lesson' => true]);

        $this->get(route('home'));

        $this->assertDatabaseCount('lessons', 0);
    }
}
