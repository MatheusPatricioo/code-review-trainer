<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Teaching;

use App\Data\ExerciseFormatHistory;
use App\Enums\ExerciseFormat;
use App\Enums\ExerciseType;
use App\Enums\Level;
use App\Models\Exercise;
use App\Services\Teaching\ExerciseFormatPlanner;
use PHPUnit\Framework\TestCase;

class ExerciseFormatPlannerTest extends TestCase
{
    private ExerciseFormatPlanner $planner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->planner = new ExerciseFormatPlanner;
    }

    public function test_the_default_format_of_the_level_is_used_when_the_exercise_has_it(): void
    {
        $this->assertSame(ExerciseFormat::Blocks, $this->planner->decide($this->exerciseWithBlocks(), Level::Reading, new ExerciseFormatHistory)->format);
    }

    public function test_dev_3_writes_in_the_free_editor(): void
    {
        $this->assertSame(ExerciseFormat::Free, $this->planner->decide($this->exerciseWithBlocks(), Level::Dev3, new ExerciseFormatHistory)->format);
    }

    public function test_a_format_the_exercise_cannot_be_shown_in_falls_back_to_the_closest_easier_one(): void
    {
        // Without gap lines, the closest easier format with its data is blocks.
        $this->assertSame(ExerciseFormat::Blocks, $this->planner->decide($this->exerciseWithBlocks(), Level::Dev1, new ExerciseFormatHistory)->format);
    }

    public function test_dev_1_fills_gaps_when_the_exercise_has_them(): void
    {
        $this->assertSame(ExerciseFormat::Gaps, $this->planner->decide($this->exerciseWithBlocksAndGaps(), Level::Dev1, new ExerciseFormatHistory)->format);
    }

    public function test_a_format_without_easier_data_falls_back_to_a_harder_one(): void
    {
        $exercise = new Exercise(['type' => ExerciseType::FixCode, 'gap_lines' => [3]]);

        $this->assertSame(ExerciseFormat::Gaps, $this->planner->decide($exercise, Level::Reading, new ExerciseFormatHistory)->format);
    }

    public function test_an_exercise_without_blocks_falls_back_to_the_free_editor(): void
    {
        $this->assertSame(ExerciseFormat::Free, $this->planner->decide(new Exercise(['type' => ExerciseType::FixCode]), Level::Reading, new ExerciseFormatHistory)->format);
    }

    public function test_dev_2_writes_on_the_skeleton_when_the_exercise_has_it(): void
    {
        $exercise = $this->exerciseWithBlocksAndGaps();
        $exercise->skeleton_code = "<?php\n\nfunction total(): int\n{\n}\n";

        $this->assertSame(ExerciseFormat::Skeleton, $this->planner->decide($exercise, Level::Dev2, new ExerciseFormatHistory)->format);
    }

    public function test_dev_2_without_a_skeleton_falls_back_to_gaps(): void
    {
        $this->assertSame(ExerciseFormat::Gaps, $this->planner->decide($this->exerciseWithBlocksAndGaps(), Level::Dev2, new ExerciseFormatHistory)->format);
    }

    private function exerciseWithBlocksAndGaps(): Exercise
    {
        $exercise = $this->exerciseWithBlocks();
        $exercise->gap_lines = [3];

        return $exercise;
    }

    private function exerciseWithBlocks(): Exercise
    {
        return new Exercise(['type' => ExerciseType::FixCode, 'parsons_blocks' => ['a();', 'b();'], 'parsons_distractors' => [['code' => 'c();', 'replaces' => 1]]]);
    }
}
