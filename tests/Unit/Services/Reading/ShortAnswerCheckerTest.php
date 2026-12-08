<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Reading;

use App\Data\ExecutedValue;
use App\Enums\ReadingExerciseType;
use App\Services\Reading\ReadingAnswerMatcher;
use App\Services\Reading\ShortAnswerChecker;
use LogicException;
use PHPUnit\Framework\TestCase;

class ShortAnswerCheckerTest extends TestCase
{
    private ShortAnswerChecker $checker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->checker = new ShortAnswerChecker(new ReadingAnswerMatcher);
    }

    public function test_predict_output_compares_the_value(): void
    {
        $this->assertTrue($this->checker->isCorrect(ReadingExerciseType::PredictOutput, new ExecutedValue('[1, 2]', '[1,2]'), '[1,2]'));
    }

    public function test_trace_variable_compares_the_traced_value(): void
    {
        $this->assertTrue($this->checker->isCorrect(ReadingExerciseType::TraceVariable, new ExecutedValue('9', ''), ' 9 '));
    }

    public function test_count_iterations_accepts_the_number(): void
    {
        $this->assertTrue($this->checker->isCorrect(ReadingExerciseType::CountIterations, $this->number(3), '3'));
    }

    public function test_count_iterations_accepts_the_number_followed_by_times(): void
    {
        $this->assertTrue($this->checker->isCorrect(ReadingExerciseType::CountIterations, $this->number(3), '3 vezes'));
    }

    public function test_count_iterations_rejects_another_number(): void
    {
        $this->assertFalse($this->checker->isCorrect(ReadingExerciseType::CountIterations, $this->number(3), '4'));
    }

    public function test_count_iterations_rejects_a_hedged_answer(): void
    {
        $this->assertFalse($this->checker->isCorrect(ReadingExerciseType::CountIterations, $this->number(3), '3 ou 4'));
    }

    public function test_which_branch_accepts_the_line_number(): void
    {
        $this->assertTrue($this->checker->isCorrect(ReadingExerciseType::WhichBranch, $this->number(6), '6'));
    }

    public function test_which_branch_accepts_the_word_line_before_the_number(): void
    {
        $this->assertTrue($this->checker->isCorrect(ReadingExerciseType::WhichBranch, $this->number(6), 'Linha 6'));
    }

    public function test_which_branch_rejects_another_line(): void
    {
        $this->assertFalse($this->checker->isCorrect(ReadingExerciseType::WhichBranch, $this->number(6), '4'));
    }

    public function test_explanations_are_not_short_answers(): void
    {
        $this->expectException(LogicException::class);

        $this->checker->isCorrect(ReadingExerciseType::ExplainFunction, new ExecutedValue('', ''), 'It adds the numbers.');
    }

    private function number(int $value): ExecutedValue
    {
        return new ExecutedValue((string) $value, (string) $value);
    }
}
