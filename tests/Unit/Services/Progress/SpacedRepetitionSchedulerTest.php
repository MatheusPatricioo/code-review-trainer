<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Progress;

use App\Data\TopicSchedule;
use App\Enums\Confidence;
use App\Services\Progress\SpacedRepetitionScheduler;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use Tests\TestCase;

class SpacedRepetitionSchedulerTest extends TestCase
{
    private SpacedRepetitionScheduler $scheduler;

    private CarbonImmutable $now;

    protected function setUp(): void
    {
        parent::setUp();

        $this->scheduler = new SpacedRepetitionScheduler(intervalsInDays: [1, 3, 7, 14, 30]);
        $this->now = CarbonImmutable::parse('2026-12-08 10:00:00');
    }

    public function test_failing_a_topic_never_reviewed_schedules_it_after_the_first_interval(): void
    {
        $schedule = $this->scheduler->afterReview(new TopicSchedule(false, 0, null), passed: false, now: $this->now);

        $this->assertEquals(new TopicSchedule(false, 0, CarbonImmutable::parse('2026-12-09 10:00:00')), $schedule);
    }

    public function test_failing_a_topic_on_a_later_step_goes_back_to_the_first_interval(): void
    {
        $schedule = $this->scheduler->afterReview(new TopicSchedule(false, 3, $this->now->subHour()), passed: false, now: $this->now);

        $this->assertEquals(new TopicSchedule(false, 0, CarbonImmutable::parse('2026-12-09 10:00:00')), $schedule);
    }

    public function test_failing_a_mastered_topic_loses_the_mastery(): void
    {
        $schedule = $this->scheduler->afterReview(new TopicSchedule(true, 2, $this->now->addDays(5)), passed: false, now: $this->now);

        $this->assertEquals(new TopicSchedule(false, 0, CarbonImmutable::parse('2026-12-09 10:00:00')), $schedule);
    }

    public function test_failing_while_sure_makes_the_topic_due_right_away(): void
    {
        $schedule = $this->scheduler->afterReview(new TopicSchedule(true, 2, $this->now->addDays(5)), passed: false, now: $this->now, confidence: Confidence::Sure);

        $this->assertEquals(new TopicSchedule(false, 0, $this->now), $schedule);
    }

    public function test_failing_after_a_guess_keeps_the_first_interval(): void
    {
        $schedule = $this->scheduler->afterReview(new TopicSchedule(false, 0, null), passed: false, now: $this->now, confidence: Confidence::Guessed);

        $this->assertEquals(new TopicSchedule(false, 0, CarbonImmutable::parse('2026-12-09 10:00:00')), $schedule);
    }

    public function test_passing_while_sure_follows_the_ladder(): void
    {
        $schedule = $this->scheduler->afterReview(new TopicSchedule(false, 0, $this->now->subHour()), passed: true, now: $this->now, confidence: Confidence::Sure);

        $this->assertEquals(new TopicSchedule(false, 1, CarbonImmutable::parse('2026-12-11 10:00:00')), $schedule);
    }

    public function test_passing_a_due_review_moves_to_the_next_interval(): void
    {
        $schedule = $this->scheduler->afterReview(new TopicSchedule(false, 0, $this->now->subHour()), passed: true, now: $this->now);

        $this->assertEquals(new TopicSchedule(false, 1, CarbonImmutable::parse('2026-12-11 10:00:00')), $schedule);
    }

    public function test_passing_a_due_review_keeps_the_mastery(): void
    {
        $schedule = $this->scheduler->afterReview(new TopicSchedule(true, 1, $this->now->subHour()), passed: true, now: $this->now);

        $this->assertEquals(new TopicSchedule(true, 2, CarbonImmutable::parse('2026-12-15 10:00:00')), $schedule);
    }

    public function test_after_the_last_interval_the_reviews_keep_the_last_interval(): void
    {
        $schedule = $this->scheduler->afterReview(new TopicSchedule(true, 4, $this->now->subHour()), passed: true, now: $this->now);

        $this->assertEquals(new TopicSchedule(true, 4, CarbonImmutable::parse('2027-01-07 10:00:00')), $schedule);
    }

    public function test_passing_a_review_before_it_is_due_keeps_the_schedule(): void
    {
        $notDue = new TopicSchedule(false, 1, $this->now->addDays(2));

        $this->assertEquals($notDue, $this->scheduler->afterReview($notDue, passed: true, now: $this->now));
    }

    public function test_passing_a_topic_never_failed_keeps_it_without_a_review(): void
    {
        $neverFailed = new TopicSchedule(false, 0, null);

        $this->assertEquals($neverFailed, $this->scheduler->afterReview($neverFailed, passed: true, now: $this->now));
    }

    public function test_mastering_a_topic_keeps_its_review_schedule(): void
    {
        $schedule = $this->scheduler->afterMastery(new TopicSchedule(false, 0, $this->now->addDay()));

        $this->assertEquals(new TopicSchedule(true, 0, $this->now->addDay()), $schedule);
    }

    public function test_spaced_repetition_needs_at_least_one_interval(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new SpacedRepetitionScheduler(intervalsInDays: []);
    }
}
