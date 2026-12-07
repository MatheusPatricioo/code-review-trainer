<?php

declare(strict_types=1);

namespace App\Services\Reviews;

/**
 * Review score from 0 to 10 (weights in config/scoring.php).
 */
final class ReviewScoreCalculator
{
    public function __construct(
        private readonly float $detectionWeight,
        private readonly float $verdictWeight,
        private readonly float $falsePositivePenalty,
    ) {}

    public function calculate(int $issuesTotal, int $issuesFound, int $falsePositives, bool $verdictCorrect): float
    {
        // A pull request with no issues has nothing to miss: the whole detection share is earned.
        $detectionRate = $issuesTotal === 0 ? 1.0 : $issuesFound / $issuesTotal;

        $score = $this->detectionWeight * $detectionRate
            + ($verdictCorrect ? $this->verdictWeight : 0.0)
            - $this->falsePositivePenalty * $falsePositives;

        return round(max(0.0, $score), 1);
    }
}
