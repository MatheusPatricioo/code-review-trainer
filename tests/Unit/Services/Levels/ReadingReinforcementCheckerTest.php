<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Levels;

use App\Services\Levels\ReadingReinforcementChecker;
use Tests\TestCase;

class ReadingReinforcementCheckerTest extends TestCase
{
    private ReadingReinforcementChecker $checker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->checker = new ReadingReinforcementChecker(window: 5, minCorrect: 4);
    }

    public function test_four_right_in_the_last_five_complete_the_reinforcement(): void
    {
        $this->assertTrue($this->checker->isDone([true, false, true, true, true]));
    }

    public function test_three_right_in_the_last_five_do_not(): void
    {
        $this->assertFalse($this->checker->isDone([true, false, true, false, true]));
    }

    public function test_only_the_last_five_count(): void
    {
        $this->assertFalse($this->checker->isDone([true, true, true, true, false, false, true, true]));
    }

    public function test_fewer_exercises_than_the_window_are_not_enough(): void
    {
        $this->assertFalse($this->checker->isDone([true, true, true, true]));
    }

    public function test_how_many_more_right_answers_are_missing(): void
    {
        $this->assertSame(2, $this->checker->correctMissing([true, false, true]));
    }
}
