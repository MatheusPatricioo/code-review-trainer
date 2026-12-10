<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Teaching;

use App\Data\ExerciseResult;
use App\Enums\ExerciseFormat;
use App\Services\Teaching\MasteryEvaluator;
use Tests\TestCase;

class MasteryEvaluatorTest extends TestCase
{
    private MasteryEvaluator $evaluator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->evaluator = new MasteryEvaluator;
    }

    public function test_five_right_masters_the_topic(): void
    {
        $this->assertTrue($this->evaluator->isMastered($this->results([true, true, true, true, true])));
    }

    public function test_four_right_with_the_last_two_in_a_row_masters_the_topic(): void
    {
        $this->assertTrue($this->evaluator->isMastered($this->results([false, true, true, true, true])));
    }

    public function test_four_right_with_a_mistake_in_the_last_two_does_not_master(): void
    {
        $this->assertFalse($this->evaluator->isMastered($this->results([true, true, true, false, true])));
    }

    public function test_three_right_does_not_master(): void
    {
        $this->assertFalse($this->evaluator->isMastered($this->results([false, false, true, true, true])));
    }

    public function test_an_exercise_solved_within_two_attempts_counts_as_right(): void
    {
        $results = [...$this->results([true, true, true, true]), new ExerciseResult(isCorrect: true, attempts: 2)];

        $this->assertTrue($this->evaluator->isMastered($results));
    }

    public function test_an_exercise_solved_only_on_the_third_attempt_counts_as_wrong(): void
    {
        $results = [...$this->results([true, true, true, true]), new ExerciseResult(isCorrect: true, attempts: 3)];

        $this->assertFalse($this->evaluator->isMastered($results));
    }

    public function test_the_rule_comes_from_config(): void
    {
        config(['teaching.mastery.required_correct' => 3, 'teaching.mastery.final_streak' => 1]);

        $this->assertTrue($this->evaluator->isMastered($this->results([false, true, false, true, true])));
    }

    public function test_an_exercise_counts_as_right_within_the_counted_attempts(): void
    {
        $this->assertTrue($this->evaluator->countsAsRight(new ExerciseResult(isCorrect: true, attempts: 1)));
    }

    public function test_a_wrong_exercise_never_counts_as_right(): void
    {
        $this->assertFalse($this->evaluator->countsAsRight(new ExerciseResult(isCorrect: false, attempts: 1)));
    }

    public function test_an_exercise_solved_in_an_easier_format_than_the_level_does_not_count_as_right(): void
    {
        $this->assertFalse($this->evaluator->countsAsRight(new ExerciseResult(true, 1, ExerciseFormat::Blocks, helpStep: 0, levelFormat: ExerciseFormat::Gaps)));
    }

    public function test_an_exercise_solved_in_the_format_of_the_level_counts_as_right(): void
    {
        $this->assertTrue($this->evaluator->countsAsRight(new ExerciseResult(true, 1, ExerciseFormat::Gaps, helpStep: 0, levelFormat: ExerciseFormat::Gaps)));
    }

    public function test_an_exercise_solved_in_a_harder_format_than_the_level_counts_as_right(): void
    {
        $this->assertTrue($this->evaluator->countsAsRight(new ExerciseResult(true, 1, ExerciseFormat::Free, helpStep: 0, levelFormat: ExerciseFormat::Gaps)));
    }

    public function test_an_exercise_solved_with_help_does_not_count_as_right(): void
    {
        $this->assertFalse($this->evaluator->countsAsRight(new ExerciseResult(true, 1, ExerciseFormat::Blocks, helpStep: 1, levelFormat: ExerciseFormat::Blocks)));
    }

    /**
     * @param  list<bool>  $rights
     * @return list<ExerciseResult>
     */
    private function results(array $rights): array
    {
        return array_map(fn (bool $isRight): ExerciseResult => new ExerciseResult(isCorrect: $isRight, attempts: 1), $rights);
    }
}
