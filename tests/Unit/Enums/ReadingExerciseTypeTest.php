<?php

declare(strict_types=1);

namespace Tests\Unit\Enums;

use App\Enums\ReadingExerciseType;
use PHPUnit\Framework\TestCase;

class ReadingExerciseTypeTest extends TestCase
{
    public function test_it_has_the_six_types_of_the_spec(): void
    {
        $this->assertSame(
            ['predict_output', 'trace_variable', 'count_iterations', 'which_branch', 'explain_function', 'name_mismatch'],
            array_column(ReadingExerciseType::cases(), 'value'),
        );
    }

    public function test_the_execution_types_get_their_answer_from_running_the_code(): void
    {
        $this->assertTrue(ReadingExerciseType::PredictOutput->isAnsweredByExecution());
        $this->assertTrue(ReadingExerciseType::TraceVariable->isAnsweredByExecution());
        $this->assertTrue(ReadingExerciseType::CountIterations->isAnsweredByExecution());
        $this->assertTrue(ReadingExerciseType::WhichBranch->isAnsweredByExecution());
    }

    public function test_the_explanation_types_are_not_answered_by_execution(): void
    {
        $this->assertFalse(ReadingExerciseType::ExplainFunction->isAnsweredByExecution());
        $this->assertFalse(ReadingExerciseType::NameMismatch->isAnsweredByExecution());
    }

    public function test_only_the_explanation_types_need_an_explanation(): void
    {
        $this->assertTrue(ReadingExerciseType::ExplainFunction->isExplanation());
        $this->assertTrue(ReadingExerciseType::NameMismatch->isExplanation());
        $this->assertFalse(ReadingExerciseType::PredictOutput->isExplanation());
    }

    public function test_the_explanation_types_need_a_neutral_or_misleading_function_name(): void
    {
        $this->assertTrue(ReadingExerciseType::ExplainFunction->needsNeutralName());
        $this->assertTrue(ReadingExerciseType::NameMismatch->needsMisleadingName());
        $this->assertFalse(ReadingExerciseType::PredictOutput->needsNeutralName());
        $this->assertFalse(ReadingExerciseType::ExplainFunction->needsMisleadingName());
    }
}
