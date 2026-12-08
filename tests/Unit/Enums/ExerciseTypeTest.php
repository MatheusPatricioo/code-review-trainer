<?php

declare(strict_types=1);

namespace Tests\Unit\Enums;

use App\Enums\ExerciseType;
use PHPUnit\Framework\TestCase;

class ExerciseTypeTest extends TestCase
{
    public function test_fixing_code_is_a_code_exercise(): void
    {
        $this->assertTrue(ExerciseType::FixCode->isCode());
    }

    public function test_completing_code_is_a_code_exercise(): void
    {
        $this->assertTrue(ExerciseType::CompleteCode->isCode());
    }

    public function test_writing_a_test_is_a_code_exercise(): void
    {
        $this->assertTrue(ExerciseType::WriteTest->isCode());
    }

    public function test_a_concept_question_is_not_a_code_exercise(): void
    {
        $this->assertFalse(ExerciseType::Concept->isCode());
    }

    public function test_a_reading_exercise_is_not_a_code_exercise(): void
    {
        $this->assertFalse(ExerciseType::Reading->isCode());
    }

    public function test_only_writing_a_test_checks_my_test_against_the_code(): void
    {
        $this->assertSame([ExerciseType::WriteTest], array_values(array_filter(ExerciseType::cases(), fn (ExerciseType $type): bool => $type->isAnsweredWithTest())));
    }
}
