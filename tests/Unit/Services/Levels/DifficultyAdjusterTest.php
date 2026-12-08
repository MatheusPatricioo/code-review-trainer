<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Levels;

use App\Data\DifficultyState;
use App\Services\Levels\DifficultyAdjuster;
use Tests\TestCase;

class DifficultyAdjusterTest extends TestCase
{
    private DifficultyAdjuster $adjuster;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adjuster = new DifficultyAdjuster(raiseAfterPasses: 3, lowerAfterFailures: 2, minDifficulty: 1, maxDifficulty: 5);
    }

    public function test_a_pass_adds_to_the_passing_streak(): void
    {
        $this->assertEquals(new DifficultyState(2, 2), $this->adjuster->afterReview(new DifficultyState(2, 1), passed: true));
    }

    public function test_the_difficulty_goes_up_after_the_passes_in_a_row_and_the_streak_starts_again(): void
    {
        $this->assertEquals(new DifficultyState(3, 0), $this->adjuster->afterReview(new DifficultyState(2, 2), passed: true));
    }

    public function test_a_failure_breaks_the_passing_streak(): void
    {
        $this->assertEquals(new DifficultyState(2, -1), $this->adjuster->afterReview(new DifficultyState(2, 2), passed: false));
    }

    public function test_the_difficulty_goes_down_after_the_failures_in_a_row_and_the_streak_starts_again(): void
    {
        $this->assertEquals(new DifficultyState(1, 0), $this->adjuster->afterReview(new DifficultyState(2, -1), passed: false));
    }

    public function test_a_pass_breaks_the_failing_streak(): void
    {
        $this->assertEquals(new DifficultyState(2, 1), $this->adjuster->afterReview(new DifficultyState(2, -1), passed: true));
    }

    public function test_the_difficulty_never_goes_above_the_maximum(): void
    {
        $this->assertEquals(new DifficultyState(5, 0), $this->adjuster->afterReview(new DifficultyState(5, 2), passed: true));
    }

    public function test_the_difficulty_never_goes_below_the_minimum(): void
    {
        $this->assertEquals(new DifficultyState(1, 0), $this->adjuster->afterReview(new DifficultyState(1, -1), passed: false));
    }
}
