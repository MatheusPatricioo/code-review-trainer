<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Reading;

use App\Data\ReadingResult;
use App\Enums\ReadingExerciseType;
use App\Services\Reading\ReadingPromotionCriteria;
use Tests\TestCase;

class ReadingPromotionCriteriaTest extends TestCase
{
    private ReadingPromotionCriteria $criteria;

    protected function setUp(): void
    {
        parent::setUp();

        config(['reading.promotion' => [
            'recent_window' => 10,
            'min_recent_accuracy' => 0.8,
            'min_construct_accuracy' => 0.7,
            'min_attempts_per_construct' => 3,
            'explanation_window' => 2,
            'min_explanation_score' => 7.0,
        ]]);

        $this->criteria = new ReadingPromotionCriteria;
    }

    public function test_nothing_is_met_without_attempts(): void
    {
        $report = $this->criteria->evaluate([]);

        $this->assertFalse($report->recentAccuracyMet);
        $this->assertFalse($report->explanationsMet);
        $this->assertFalse($report->allMet());
    }

    public function test_the_recent_accuracy_is_met_at_the_minimum(): void
    {
        $report = $this->criteria->evaluate($this->shortAnswers(correct: 8, wrong: 2));

        $this->assertSame(0.8, $report->recentAccuracy);
        $this->assertTrue($report->recentAccuracyMet);
    }

    public function test_the_recent_accuracy_is_not_met_below_the_minimum(): void
    {
        $report = $this->criteria->evaluate($this->shortAnswers(correct: 7, wrong: 3));

        $this->assertFalse($report->recentAccuracyMet);
    }

    public function test_the_recent_accuracy_needs_a_full_window(): void
    {
        $report = $this->criteria->evaluate($this->shortAnswers(correct: 9, wrong: 0));

        $this->assertSame(9, $report->recentCount);
        $this->assertFalse($report->recentAccuracyMet);
    }

    public function test_only_the_most_recent_attempts_count_for_the_recent_accuracy(): void
    {
        $results = [...$this->shortAnswers(correct: 0, wrong: 5), ...$this->shortAnswers(correct: 10, wrong: 0)];

        $this->assertSame(1.0, $this->criteria->evaluate($results)->recentAccuracy);
    }

    public function test_a_construct_below_the_minimum_blocks_the_passage(): void
    {
        $results = [...$this->shortAnswers(correct: 10, wrong: 0), ...$this->shortAnswers(correct: 1, wrong: 2, construct: 'recursion')];

        $report = $this->criteria->evaluate($results);

        $this->assertSame(['recursion'], $report->weakConstructs);
        $this->assertFalse($report->constructsMet);
    }

    public function test_a_construct_with_few_attempts_is_not_judged_yet(): void
    {
        $results = [...$this->shortAnswers(correct: 10, wrong: 0), ...$this->shortAnswers(correct: 0, wrong: 2, construct: 'recursion')];

        $this->assertTrue($this->criteria->evaluate($results)->constructsMet);
    }

    public function test_it_reports_the_accuracy_of_each_construct(): void
    {
        $results = [...$this->shortAnswers(correct: 3, wrong: 1), ...$this->shortAnswers(correct: 1, wrong: 1, construct: 'recursion')];

        $this->assertSame(['loops_and_arrays' => 0.75, 'recursion' => 0.5], $this->criteria->evaluate($results)->constructAccuracies);
    }

    public function test_the_explanations_are_met_with_a_high_average(): void
    {
        $report = $this->criteria->evaluate([$this->explanation(6.0), $this->explanation(8.0)]);

        $this->assertSame(7.0, $report->explanationAverage);
        $this->assertTrue($report->explanationsMet);
    }

    public function test_the_explanations_are_not_met_with_a_low_average(): void
    {
        $this->assertFalse($this->criteria->evaluate([$this->explanation(6.0), $this->explanation(7.5)])->explanationsMet);
    }

    public function test_the_explanations_need_a_full_window(): void
    {
        $this->assertFalse($this->criteria->evaluate([$this->explanation(9.0)])->explanationsMet);
    }

    public function test_only_the_most_recent_explanations_count(): void
    {
        $report = $this->criteria->evaluate([$this->explanation(1.0), $this->explanation(7.0), $this->explanation(9.0)]);

        $this->assertSame(8.0, $report->explanationAverage);
    }

    public function test_only_explain_function_counts_as_an_explanation(): void
    {
        $nameMismatch = new ReadingResult('loops_and_arrays', ReadingExerciseType::NameMismatch, true, 9.0);

        $this->assertSame(0, $this->criteria->evaluate([$nameMismatch, $nameMismatch])->explanationCount);
    }

    public function test_every_criterion_met_allows_the_passage(): void
    {
        $results = [...$this->shortAnswers(correct: 8, wrong: 0), $this->explanation(8.0), $this->explanation(7.0)];

        $this->assertTrue($this->criteria->evaluate($results)->allMet());
    }

    /**
     * @return list<ReadingResult>
     */
    private function shortAnswers(int $correct, int $wrong, string $construct = 'loops_and_arrays'): array
    {
        return [
            ...array_fill(0, $correct, new ReadingResult($construct, ReadingExerciseType::PredictOutput, true, null)),
            ...array_fill(0, $wrong, new ReadingResult($construct, ReadingExerciseType::PredictOutput, false, null)),
        ];
    }

    private function explanation(float $score): ReadingResult
    {
        return new ReadingResult('loops_and_arrays', ReadingExerciseType::ExplainFunction, $score >= 7.0, $score);
    }
}
