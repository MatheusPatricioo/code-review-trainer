<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Reading;

use App\Data\ExecutedValue;
use App\Data\ExecutionStep;
use App\Data\ExecutionTrace;
use App\Data\ReadingQuestionDetails;
use App\Data\TracedRun;
use App\Enums\ReadingExerciseType;
use App\Exceptions\AmbiguousReadingExerciseException;
use App\Services\Reading\ExecutionAnswerResolver;
use LogicException;
use PHPUnit\Framework\TestCase;

class ExecutionAnswerResolverTest extends TestCase
{
    private ExecutionAnswerResolver $resolver;

    private TracedRun $run;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resolver = new ExecutionAnswerResolver;

        // Line 5 runs twice ($total 1, then 3), the branch on line 7 runs, the one on line 9 does not.
        $this->run = new TracedRun(new ExecutedValue("'big'", '"big"'), new ExecutionTrace([
            new ExecutionStep(3, 'sumAll', 1, ['total' => '0']),
            new ExecutionStep(5, 'sumAll', 1, ['total' => '1']),
            new ExecutionStep(5, 'sumAll', 1, ['total' => '3']),
            new ExecutionStep(7, 'sumAll', 1, ['total' => '3']),
        ], truncated: false));
    }

    public function test_predict_output_is_the_value_the_call_returned(): void
    {
        $answer = $this->resolver->resolve(ReadingExerciseType::PredictOutput, new ReadingQuestionDetails, $this->run);

        $this->assertEquals(new ExecutedValue("'big'", '"big"'), $answer);
    }

    public function test_trace_variable_is_the_value_after_the_asked_run_of_the_line(): void
    {
        $answer = $this->resolver->resolve(ReadingExerciseType::TraceVariable, new ReadingQuestionDetails(variable: 'total', line: 5, occurrence: 2), $this->run);

        $this->assertSame('3', $answer->export);
    }

    public function test_trace_variable_is_ambiguous_when_the_line_did_not_run_that_many_times(): void
    {
        $this->expectException(AmbiguousReadingExerciseException::class);

        $this->resolver->resolve(ReadingExerciseType::TraceVariable, new ReadingQuestionDetails(variable: 'total', line: 5, occurrence: 3), $this->run);
    }

    public function test_count_iterations_is_how_many_times_the_line_ran(): void
    {
        $answer = $this->resolver->resolve(ReadingExerciseType::CountIterations, new ReadingQuestionDetails(line: 5), $this->run);

        $this->assertSame('2', $answer->export);
    }

    public function test_count_iterations_is_ambiguous_when_the_trace_was_cut(): void
    {
        $cutRun = new TracedRun($this->run->result, new ExecutionTrace($this->run->trace->steps, truncated: true));

        $this->expectException(AmbiguousReadingExerciseException::class);

        $this->resolver->resolve(ReadingExerciseType::CountIterations, new ReadingQuestionDetails(line: 5), $cutRun);
    }

    public function test_which_branch_is_the_only_candidate_line_that_ran(): void
    {
        $answer = $this->resolver->resolve(ReadingExerciseType::WhichBranch, new ReadingQuestionDetails(candidateLines: [7, 9]), $this->run);

        $this->assertSame('7', $answer->export);
    }

    public function test_which_branch_is_ambiguous_when_more_than_one_candidate_ran(): void
    {
        $this->expectException(AmbiguousReadingExerciseException::class);

        $this->resolver->resolve(ReadingExerciseType::WhichBranch, new ReadingQuestionDetails(candidateLines: [5, 7]), $this->run);
    }

    public function test_which_branch_is_ambiguous_when_no_candidate_ran(): void
    {
        $this->expectException(AmbiguousReadingExerciseException::class);

        $this->resolver->resolve(ReadingExerciseType::WhichBranch, new ReadingQuestionDetails(candidateLines: [9, 11]), $this->run);
    }

    public function test_explanation_types_have_no_answer_from_the_run(): void
    {
        $this->expectException(LogicException::class);

        $this->resolver->resolve(ReadingExerciseType::ExplainFunction, new ReadingQuestionDetails, $this->run);
    }
}
