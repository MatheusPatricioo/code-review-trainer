<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Profile;

use App\Data\ActivityEvent;
use App\Data\LevelActivity;
use App\Enums\Level;
use App\Enums\Track;
use App\Services\Profile\ActivityCountersCalculator;
use PHPUnit\Framework\TestCase;

class ActivityCountersCalculatorTest extends TestCase
{
    private ActivityCountersCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = new ActivityCountersCalculator;
    }

    public function test_every_level_of_the_track_shows_even_without_activity(): void
    {
        $activities = $this->calculator->count(Track::Main, Level::cases(), [], [], [], []);

        $this->assertSame(Level::cases(), array_map(fn (LevelActivity $activity): Level => $activity->level, $activities));
    }

    public function test_without_any_review_the_approval_rate_is_empty(): void
    {
        $this->assertNull($this->dev2(reviews: [])->approvalRate());
    }

    public function test_reviews_are_counted_by_level(): void
    {
        $reviews = [$this->event(Level::Dev2), $this->event(Level::Dev2), $this->event(Level::Dev1)];

        $this->assertSame(2, $this->dev2(reviews: $reviews)->reviews);
    }

    public function test_only_passed_reviews_count_as_passed(): void
    {
        $reviews = [$this->event(Level::Dev2), $this->event(Level::Dev2, passed: false)];

        $this->assertSame(1, $this->dev2(reviews: $reviews)->passedReviews);
    }

    public function test_the_approval_rate_is_passed_over_done(): void
    {
        $reviews = [...array_fill(0, 8, $this->event(Level::Dev2)), ...array_fill(0, 2, $this->event(Level::Dev2, passed: false))];

        $this->assertSame(0.8, $this->dev2(reviews: $reviews)->approvalRate());
    }

    public function test_another_track_does_not_count(): void
    {
        $reviews = [new ActivityEvent(Track::Ai, Level::Dev2)];

        $this->assertSame(0, $this->dev2(reviews: $reviews)->reviews);
    }

    public function test_level_exams_count_done_and_passed(): void
    {
        $exams = [$this->event(Level::Dev2), $this->event(Level::Dev2, passed: false)];

        $activity = $this->dev2(levelExams: $exams);

        $this->assertSame([2, 1], [$activity->levelExams, $activity->passedLevelExams]);
    }

    public function test_solved_exercises_are_counted_by_level(): void
    {
        $this->assertSame(1, $this->dev2(solvedExercises: [$this->event(Level::Dev2), $this->event(Level::Dev3)])->solvedExercises);
    }

    public function test_found_real_bugs_are_counted_by_level(): void
    {
        $this->assertSame(1, $this->dev2(foundRealBugs: [$this->event(Level::Dev2), $this->event(Level::Dev1)])->realBugsFound);
    }

    public function test_mastered_topics_are_counted_by_level(): void
    {
        $this->assertSame(2, $this->dev2(masteredTopics: [$this->event(Level::Dev2), $this->event(Level::Dev2)])->masteredTopics);
    }

    /**
     * @param  list<ActivityEvent>  $reviews
     * @param  list<ActivityEvent>  $levelExams
     * @param  list<ActivityEvent>  $solvedExercises
     * @param  list<ActivityEvent>  $masteredTopics
     * @param  list<ActivityEvent>  $foundRealBugs
     */
    private function dev2(array $reviews = [], array $levelExams = [], array $solvedExercises = [], array $masteredTopics = [], array $foundRealBugs = []): LevelActivity
    {
        return $this->calculator->count(Track::Main, [Level::Dev2], $reviews, $levelExams, $solvedExercises, $masteredTopics, $foundRealBugs)[0];
    }

    private function event(Level $level, bool $passed = true): ActivityEvent
    {
        return new ActivityEvent(Track::Main, $level, $passed);
    }
}
