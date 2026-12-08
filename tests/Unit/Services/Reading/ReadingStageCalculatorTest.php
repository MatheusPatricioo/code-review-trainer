<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Reading;

use App\Services\Reading\ReadingStageCalculator;
use Tests\TestCase;

class ReadingStageCalculatorTest extends TestCase
{
    private ReadingStageCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'reading.progression' => ['advance_window' => 5, 'advance_min_correct' => 4, 'fall_back_after_wrong_in_a_row' => 3],
            'reading.stages' => [1 => [], 2 => [], 3 => []],
        ]);

        $this->calculator = new ReadingStageCalculator;
    }

    public function test_it_starts_at_the_first_stage(): void
    {
        $this->assertSame(1, $this->calculator->stageAfter([]));
    }

    public function test_it_moves_up_after_enough_right_answers_in_the_window(): void
    {
        $this->assertSame(2, $this->calculator->stageAfter([true, true, false, true, true]));
    }

    public function test_it_stays_when_the_window_has_too_many_wrong_answers(): void
    {
        $this->assertSame(1, $this->calculator->stageAfter([true, true, false, true, false]));
    }

    public function test_it_waits_for_a_full_window_before_moving_up(): void
    {
        $this->assertSame(1, $this->calculator->stageAfter([true, true, true, true]));
    }

    public function test_the_window_starts_again_after_moving_up(): void
    {
        $this->assertSame(2, $this->calculator->stageAfter([true, true, true, true, true, true, true, true, true]));
    }

    public function test_it_keeps_moving_up_while_doing_well(): void
    {
        $this->assertSame(3, $this->calculator->stageAfter(array_fill(0, 10, true)));
    }

    public function test_it_does_not_go_above_the_last_stage(): void
    {
        $this->assertSame(3, $this->calculator->stageAfter(array_fill(0, 30, true)));
    }

    public function test_it_moves_down_after_wrong_answers_in_a_row(): void
    {
        $this->assertSame(1, $this->calculator->stageAfter([...array_fill(0, 5, true), false, false, false]));
    }

    public function test_a_right_answer_breaks_the_wrong_streak(): void
    {
        $this->assertSame(2, $this->calculator->stageAfter([...array_fill(0, 5, true), false, false, true, false, false]));
    }

    public function test_it_does_not_go_below_the_first_stage(): void
    {
        $this->assertSame(1, $this->calculator->stageAfter([false, false, false, false, false, false]));
    }
}
