<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Reviews;

use App\Enums\Level;
use App\Services\Reviews\ReferenceTimeCalculator;
use PHPUnit\Framework\TestCase;

class ReferenceTimeCalculatorTest extends TestCase
{
    private ReferenceTimeCalculator $calculator;

    private string $diffWithFourChangedLines;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = new ReferenceTimeCalculator(
            baseSeconds: 120,
            secondsPerChangedLine: 6,
            secondsPerFile: 60,
            levelMultipliers: ['dev_1' => 1.0, 'dev_2' => 1.2, 'dev_3' => 1.4],
            difficultyStep: 0.1,
        );
        $this->diffWithFourChangedLines = implode("\n", [
            'diff --git a/app/A.php b/app/A.php',
            '--- a/app/A.php',
            '+++ b/app/A.php',
            '@@ -1,3 +1,4 @@',
            ' <?php',
            '-old();',
            '+new();',
            '+more();',
            '+evenMore();',
            ' end();',
        ]);
    }

    public function test_it_counts_only_added_and_removed_lines_of_the_diff(): void
    {
        $this->assertSame(4, $this->calculator->changedLines($this->diffWithFourChangedLines));
    }

    public function test_the_base_reference_adds_time_for_each_changed_line_and_file(): void
    {
        // 120 + 4 x 6 + 1 x 60
        $this->assertSame(204, $this->calculator->seconds($this->diffWithFourChangedLines, fileCount: 1, level: Level::Dev1, difficulty: 1));
    }

    public function test_a_higher_level_takes_longer(): void
    {
        // 204 x 1.4
        $this->assertSame(286, $this->calculator->seconds($this->diffWithFourChangedLines, fileCount: 1, level: Level::Dev3, difficulty: 1));
    }

    public function test_a_higher_difficulty_takes_longer(): void
    {
        // 204 x (1 + 0.1 x 4)
        $this->assertSame(286, $this->calculator->seconds($this->diffWithFourChangedLines, fileCount: 1, level: Level::Dev1, difficulty: 5));
    }

    public function test_the_speed_ratio_is_the_time_spent_over_the_reference(): void
    {
        $this->assertSame(0.75, $this->calculator->speedRatio(timeSpentSeconds: 150, referenceSeconds: 200));
    }

    public function test_the_speed_ratio_is_zero_when_there_is_no_reference(): void
    {
        $this->assertSame(0.0, $this->calculator->speedRatio(timeSpentSeconds: 150, referenceSeconds: 0));
    }
}
