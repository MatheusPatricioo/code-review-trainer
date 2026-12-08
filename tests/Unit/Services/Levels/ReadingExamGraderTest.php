<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Levels;

use App\Data\ReadingExamItemResult;
use App\Enums\ExamPart;
use App\Services\Levels\ReadingExamGrader;
use Tests\TestCase;

class ReadingExamGraderTest extends TestCase
{
    private ReadingExamGrader $grader;

    protected function setUp(): void
    {
        parent::setUp();

        $this->grader = new ReadingExamGrader(minTotalAccuracy: 0.75, minAdaptiveAccuracy: 0.5);
    }

    public function test_the_accuracies_of_everything_and_of_the_adaptive_part(): void
    {
        $grade = $this->grader->grade([$this->core(true), $this->core(true), $this->adaptive(true), $this->adaptive(false)]);

        $this->assertEquals([0.75, 0.5], [$grade->totalAccuracy, $grade->adaptiveAccuracy]);
    }

    public function test_it_passes_with_both_minimums(): void
    {
        $this->assertTrue($this->grader->grade([$this->core(true), $this->core(true), $this->adaptive(true), $this->adaptive(false)])->passed);
    }

    public function test_a_low_total_fails(): void
    {
        $this->assertFalse($this->grader->grade([$this->core(false), $this->core(false), $this->adaptive(true), $this->adaptive(true)])->passed);
    }

    public function test_a_low_adaptive_part_fails(): void
    {
        $this->assertFalse($this->grader->grade([$this->core(true), $this->core(true), $this->core(true), $this->core(true), $this->core(true), $this->adaptive(false)])->passed);
    }

    public function test_the_failed_constructs_are_those_of_the_wrong_answers_without_repeating(): void
    {
        $grade = $this->grader->grade([$this->core(false, 'recursion'), $this->adaptive(false, 'recursion'), $this->adaptive(false, 'loops_and_arrays'), $this->core(true, 'conditionals')]);

        $this->assertSame(['recursion', 'loops_and_arrays'], $grade->failedConstructs);
    }

    private function core(bool $correct, string $construct = 'conditionals'): ReadingExamItemResult
    {
        return new ReadingExamItemResult(ExamPart::Core, $construct, $correct);
    }

    private function adaptive(bool $correct, string $construct = 'recursion'): ReadingExamItemResult
    {
        return new ReadingExamItemResult(ExamPart::Adaptive, $construct, $correct);
    }
}
