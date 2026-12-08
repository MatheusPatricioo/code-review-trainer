<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Progress;

use App\Data\TopicSchedule;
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

        $this->scheduler = new SpacedRepetitionScheduler(intervalsInDays: [3, 7, 14, 30]);
        $this->now = CarbonImmutable::parse('2026-12-08 10:00:00');
    }

    public function test_mastering_a_topic_schedules_the_first_review_after_the_first_interval(): void
    {
        $schedule = $this->scheduler->afterMastery($this->now);

        $this->assertEquals(new TopicSchedule(true, 0, CarbonImmutable::parse('2026-12-11 10:00:00')), $schedule);
    }

    public function test_passing_a_due_review_moves_to_the_next_interval(): void
    {
        $due = new TopicSchedule(true, 0, $this->now->subHour());

        $schedule = $this->scheduler->afterReview($due, passed: true, now: $this->now);

        $this->assertEquals(new TopicSchedule(true, 1, CarbonImmutable::parse('2026-12-15 10:00:00')), $schedule);
    }

    public function test_after_the_last_interval_the_reviews_keep_the_last_interval(): void
    {
        $due = new TopicSchedule(true, 3, $this->now->subHour());

        $schedule = $this->scheduler->afterReview($due, passed: true, now: $this->now);

        $this->assertEquals(new TopicSchedule(true, 3, CarbonImmutable::parse('2027-01-07 10:00:00')), $schedule);
    }

    public function test_passing_a_review_before_it_is_due_keeps_the_schedule(): void
    {
        $notDue = new TopicSchedule(true, 1, $this->now->addDays(2));

        $schedule = $this->scheduler->afterReview($notDue, passed: true, now: $this->now);

        $this->assertEquals($notDue, $schedule);
    }

    public function test_failing_a_mastered_topic_loses_the_mastery_and_makes_it_due_now(): void
    {
        $mastered = new TopicSchedule(true, 2, $this->now->addDays(5));

        $schedule = $this->scheduler->afterReview($mastered, passed: false, now: $this->now);

        $this->assertEquals(new TopicSchedule(false, 0, $this->now), $schedule);
    }

    public function test_passing_a_topic_that_lost_its_mastery_clears_the_priority(): void
    {
        $lostMastery = new TopicSchedule(false, 0, $this->now->subDay());

        $schedule = $this->scheduler->afterReview($lostMastery, passed: true, now: $this->now);

        $this->assertEquals(new TopicSchedule(false, 0, null), $schedule);
    }

    public function test_failing_a_topic_that_was_never_mastered_keeps_it_without_a_review(): void
    {
        $neverMastered = new TopicSchedule(false, 0, null);

        $schedule = $this->scheduler->afterReview($neverMastered, passed: false, now: $this->now);

        $this->assertEquals($neverMastered, $schedule);
    }

    public function test_failing_a_topic_that_lost_its_mastery_keeps_it_due(): void
    {
        $lostMastery = new TopicSchedule(false, 0, $this->now->subDay());

        $schedule = $this->scheduler->afterReview($lostMastery, passed: false, now: $this->now);

        $this->assertEquals($lostMastery, $schedule);
    }

    public function test_spaced_repetition_needs_at_least_one_interval(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new SpacedRepetitionScheduler(intervalsInDays: []);
    }
}
