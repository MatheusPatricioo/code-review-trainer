<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use App\Data\ReviewMetrics;
use App\Data\ScoringWeights;

/**
 * Final score from 0 to 10, combining the metrics of section 6 with the weights of config/scoring.php.
 */
final class ReviewScoreCalculator
{
    public function __construct(
        private readonly ScoringWeights $weights,
        private readonly float $falsePositivePenalty,
        private readonly float $noiseMultiplierWithSeriousIssues,
        private readonly float $passingScore,
        private readonly float $deepDiveWeight,
    ) {}

    /**
     * @param  float|null  $depthScore  0 to 1, only for dev_3 (spec, section 4.1): it takes its weight and the other
     *                                  metrics shrink in proportion, so the score still goes up to 10
     */
    public function calculate(ReviewMetrics $metrics, ?float $depthScore = null): float
    {
        $score = $this->metricPoints($metrics);

        if ($depthScore !== null) {
            $score = $score * (10 - $this->deepDiveWeight) / 10 + $this->deepDiveWeight * $depthScore;
        }

        $score = max(0.0, $score - $this->falsePositivePenalty * $metrics->falsePositiveCount);

        return round(min(10.0, $score + $this->timeBonus($score, $metrics)), 1);
    }

    public function passed(float $finalScore): bool
    {
        return $finalScore >= $this->passingScore;
    }

    /**
     * The points of the metrics of section 6, up to 10, before the false positive penalty.
     */
    private function metricPoints(ReviewMetrics $metrics): float
    {
        return $this->weights->detection * $metrics->detectionRate
            + ($metrics->verdictCorrect ? $this->weights->verdict : 0.0)
            + $this->weights->conceptAnswer * $metrics->conceptAnswerScore
            + $this->weights->severity * $this->earned($metrics->severityAccuracy, $metrics)
            + $this->weights->commentQuality * $this->earned($metrics->commentQuality, $metrics)
            + $this->weights->prioritization * $metrics->prioritizationScore
            + $this->weights->actionability * $metrics->actionabilityScore
            + $this->weights->noise * (1 - $this->noisePenalty($metrics));
    }

    /**
     * A metric with nothing to measure is earned on a pull request without issues and lost on one with issues.
     */
    private function earned(?float $metric, ReviewMetrics $metrics): float
    {
        return $metric ?? ($metrics->hasIssues ? 0.0 : 1.0);
    }

    /**
     * Noise weighs more when the pull request has a blocker or major issue (spec, section 6, "Julgamento").
     */
    private function noisePenalty(ReviewMetrics $metrics): float
    {
        $multiplier = $metrics->hasSeriousIssue ? $this->noiseMultiplierWithSeriousIssues : 1.0;

        return min(1.0, $metrics->noiseRatio * $multiplier);
    }

    /**
     * Time only helps, and only a review that already passes (spec, section 6.1).
     */
    private function timeBonus(float $scoreWithoutTime, ReviewMetrics $metrics): float
    {
        if ($this->weights->time <= 0.0 || ! $this->passed(round($scoreWithoutTime, 1)) || $metrics->speedRatio >= 1.0) {
            return 0.0;
        }

        return $this->weights->time * (1 - $metrics->speedRatio);
    }
}
