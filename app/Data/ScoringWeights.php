<?php

declare(strict_types=1);

namespace App\Data;

/**
 * How many of the 10 points each metric is worth (config/scoring.php).
 */
final readonly class ScoringWeights
{
    public function __construct(
        public float $detection,
        public float $verdict,
        public float $conceptAnswer,
        public float $severity,
        public float $commentQuality,
        public float $prioritization,
        public float $actionability,
        public float $noise,
        public float $time,
    ) {}

    /**
     * @param  array<string, float|int>  $weights
     */
    public static function fromArray(array $weights): self
    {
        return new self(
            detection: (float) $weights['detection'],
            verdict: (float) $weights['verdict'],
            conceptAnswer: (float) $weights['concept_answer'],
            severity: (float) $weights['severity'],
            commentQuality: (float) $weights['comment_quality'],
            prioritization: (float) $weights['prioritization'],
            actionability: (float) $weights['actionability'],
            noise: (float) $weights['noise'],
            time: (float) $weights['time'],
        );
    }
}
