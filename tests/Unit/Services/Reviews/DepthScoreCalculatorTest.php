<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Reviews;

use App\Data\DeepDiveJudgement;
use App\Services\Reviews\DepthScoreCalculator;
use PHPUnit\Framework\TestCase;

class DepthScoreCalculatorTest extends TestCase
{
    private DepthScoreCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = new DepthScoreCalculator(coverage: 0.4, technicalAccuracy: 0.3, tradeOffs: 0.1, followUps: 0.2);
    }

    public function test_covering_everything_with_full_marks_is_full_depth(): void
    {
        $this->assertSame(1.0, $this->calculator->calculate($this->judgement(covered: 4, accuracy: 10, tradeOffs: 10, followUps: [10, 10, 10]), expectedConcepts: 4));
    }

    public function test_the_coverage_is_the_share_of_the_expected_concepts(): void
    {
        // 0.4 x 0.5 + 0.3 + 0.1 + 0.2
        $this->assertSame(0.8, $this->calculator->calculate($this->judgement(covered: 2, accuracy: 10, tradeOffs: 10, followUps: [10]), expectedConcepts: 4));
    }

    public function test_the_marks_from_zero_to_ten_count_with_their_weights(): void
    {
        // 0.4 + 0.3 x 0.5 + 0.1 x 0 + 0.2 x 0.5
        $this->assertSame(0.65, $this->calculator->calculate($this->judgement(covered: 4, accuracy: 5, tradeOffs: 0, followUps: [10, 0]), expectedConcepts: 4));
    }

    public function test_without_follow_up_answers_their_part_is_lost(): void
    {
        $this->assertSame(0.8, $this->calculator->calculate($this->judgement(covered: 4, accuracy: 10, tradeOffs: 10, followUps: []), expectedConcepts: 4));
    }

    public function test_without_expected_concepts_the_coverage_is_full(): void
    {
        $this->assertSame(1.0, $this->calculator->calculate($this->judgement(covered: 0, accuracy: 10, tradeOffs: 10, followUps: [10]), expectedConcepts: 0));
    }

    /**
     * @param  list<int>  $followUps
     */
    private function judgement(int $covered, int $accuracy, int $tradeOffs, array $followUps): DeepDiveJudgement
    {
        return new DeepDiveJudgement(
            conceptsCovered: array_map(fn (int $number): string => "concept {$number}", $covered > 0 ? range(1, $covered) : []),
            technicalAccuracy: (float) $accuracy,
            tradeOffs: (float) $tradeOffs,
            followUpScores: array_map('floatval', $followUps),
            followUpFeedback: array_map(fn (): string => 'ok', $followUps),
            feedback: 'Bom aprofundamento.',
        );
    }
}
