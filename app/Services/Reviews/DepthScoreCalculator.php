<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use App\Data\DeepDiveJudgement;

/**
 * Depth from 0 to 1 (spec, section 4.1): coverage of the expected concepts, technical accuracy, trade-offs and the
 * answers to the follow-up questions, with the weights of config/scoring.php.
 */
final class DepthScoreCalculator
{
    public function __construct(
        private readonly float $coverage,
        private readonly float $technicalAccuracy,
        private readonly float $tradeOffs,
        private readonly float $followUps,
    ) {}

    public function calculate(DeepDiveJudgement $judgement, int $expectedConcepts): float
    {
        $coverage = $expectedConcepts === 0 ? 1.0 : min(1.0, count($judgement->conceptsCovered) / $expectedConcepts);
        $followUps = $judgement->followUpScores === [] ? 0.0 : array_sum($judgement->followUpScores) / count($judgement->followUpScores) / 10;

        $score = $this->coverage * $coverage
            + $this->technicalAccuracy * $judgement->technicalAccuracy / 10
            + $this->tradeOffs * $judgement->tradeOffs / 10
            + $this->followUps * $followUps;

        return round($score / ($this->coverage + $this->technicalAccuracy + $this->tradeOffs + $this->followUps), 3);
    }
}
