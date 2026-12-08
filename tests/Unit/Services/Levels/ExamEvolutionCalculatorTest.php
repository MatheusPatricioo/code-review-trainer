<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Levels;

use App\Data\ExamGrade;
use App\Services\Levels\ExamEvolutionCalculator;
use Tests\TestCase;

class ExamEvolutionCalculatorTest extends TestCase
{
    public function test_the_first_exam_has_no_change(): void
    {
        $points = (new ExamEvolutionCalculator)->calculate([$this->grade(core: 6.0, adaptive: 5.0)]);

        $this->assertNull($points[0]->change);
    }

    public function test_the_change_compares_only_the_core_scores(): void
    {
        $points = (new ExamEvolutionCalculator)->calculate([$this->grade(core: 6.0, adaptive: 9.0), $this->grade(core: 7.5, adaptive: 3.0)]);

        $this->assertEquals([7.5, 1.5], [$points[1]->coreScore, $points[1]->change]);
    }

    public function test_a_lower_core_score_is_a_negative_change(): void
    {
        $points = (new ExamEvolutionCalculator)->calculate([$this->grade(8.0, 8.0), $this->grade(9.0, 8.0), $this->grade(8.5, 10.0)]);

        $this->assertEquals(-0.5, $points[2]->change);
    }

    private function grade(float $core, float $adaptive): ExamGrade
    {
        return new ExamGrade($core, $adaptive, ($core + $adaptive) / 2, true, []);
    }
}
