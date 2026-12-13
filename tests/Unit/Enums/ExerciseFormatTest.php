<?php

declare(strict_types=1);

namespace Tests\Unit\Enums;

use App\Enums\ExerciseFormat;
use App\Enums\Level;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ExerciseFormatTest extends TestCase
{
    /**
     * @return array<string, array{Level, ExerciseFormat}>
     */
    public static function defaults(): array
    {
        return [
            'reading' => [Level::Reading, ExerciseFormat::Blocks],
            'dev 1' => [Level::Dev1, ExerciseFormat::Gaps],
            'dev 2' => [Level::Dev2, ExerciseFormat::Skeleton],
            'dev 3' => [Level::Dev3, ExerciseFormat::Free],
            'ai fundamentals' => [Level::AiFundamentals, ExerciseFormat::Gaps],
            'ai applied' => [Level::AiApplied, ExerciseFormat::Skeleton],
            'ai architecture' => [Level::AiArchitecture, ExerciseFormat::Free],
        ];
    }

    #[DataProvider('defaults')]
    public function test_each_level_has_a_default_format(Level $level, ExerciseFormat $format): void
    {
        $this->assertSame($format, ExerciseFormat::defaultFor($level));
    }

    public function test_the_next_harder_format_of_blocks_is_gaps(): void
    {
        $this->assertSame(ExerciseFormat::Gaps, ExerciseFormat::Blocks->harder());
    }

    public function test_nothing_is_harder_than_the_free_editor(): void
    {
        $this->assertNull(ExerciseFormat::Free->harder());
    }

    public function test_the_next_easier_format_of_the_free_editor_is_the_skeleton(): void
    {
        $this->assertSame(ExerciseFormat::Skeleton, ExerciseFormat::Free->easier());
    }

    public function test_nothing_is_easier_than_blocks(): void
    {
        $this->assertNull(ExerciseFormat::Blocks->easier());
    }

    public function test_writing_formats_are_harder_than_blocks(): void
    {
        $this->assertTrue(ExerciseFormat::Gaps->isHarderThan(ExerciseFormat::Blocks));
        $this->assertFalse(ExerciseFormat::Blocks->isHarderThan(ExerciseFormat::Blocks));
    }
}
