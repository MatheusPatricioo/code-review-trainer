<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Progress;

use App\Data\ExerciseOutcome;
use App\Enums\ExerciseFormat;
use App\Services\Progress\ExerciseFormatStatisticsCalculator;
use PHPUnit\Framework\TestCase;

class ExerciseFormatStatisticsCalculatorTest extends TestCase
{
    private ExerciseFormatStatisticsCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = new ExerciseFormatStatisticsCalculator;
    }

    public function test_it_counts_the_exercises_and_the_right_rate_of_each_format(): void
    {
        $statistics = $this->calculator->calculate([$this->outcome(ExerciseFormat::Gaps, true), $this->outcome(ExerciseFormat::Gaps, false), $this->outcome(ExerciseFormat::Blocks, true)], 30);

        $this->assertSame([
            ['format' => ExerciseFormat::Blocks, 'count' => 1, 'rightRate' => 1.0],
            ['format' => ExerciseFormat::Gaps, 'count' => 2, 'rightRate' => 0.5],
        ], $statistics->byFormat);
    }

    public function test_without_exercises_there_is_nothing_to_show(): void
    {
        $statistics = $this->calculator->calculate([], 30);

        $this->assertSame([[], []], [$statistics->byFormat, $statistics->timeline]);
    }

    public function test_the_timeline_keeps_only_the_last_exercises_in_order(): void
    {
        $statistics = $this->calculator->calculate([$this->outcome(ExerciseFormat::Blocks, false), $this->outcome(ExerciseFormat::Gaps, true), $this->outcome(ExerciseFormat::Skeleton, true)], 2);

        $this->assertSame([['format' => ExerciseFormat::Gaps, 'right' => true], ['format' => ExerciseFormat::Skeleton, 'right' => true]], $statistics->timeline);
    }

    public function test_an_exercise_solved_with_help_is_not_a_right_answer(): void
    {
        $withHelp = new ExerciseOutcome(ExerciseFormat::Blocks, right: false, wrong: false, usedHelp: true);

        $this->assertSame(0.0, $this->calculator->calculate([$withHelp], 30)->byFormat[0]['rightRate']);
    }

    private function outcome(ExerciseFormat $format, bool $right): ExerciseOutcome
    {
        return new ExerciseOutcome($format, right: $right, wrong: ! $right, usedHelp: false);
    }
}
