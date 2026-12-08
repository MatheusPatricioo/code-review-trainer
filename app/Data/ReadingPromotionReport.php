<?php

declare(strict_types=1);

namespace App\Data;

/**
 * Where I stand on each criterion for passing from reading to dev_1 (spec, section 4.0).
 */
final readonly class ReadingPromotionReport
{
    /**
     * @param  array<string, float>  $constructAccuracies  construct => accuracy from 0 to 1
     * @param  list<string>  $weakConstructs  judged constructs below the minimum
     */
    public function __construct(
        public int $attemptsCount,
        public float $recentAccuracy,
        public int $recentCount,
        public bool $recentAccuracyMet,
        public array $constructAccuracies,
        public array $weakConstructs,
        public bool $constructsMet,
        public ?float $explanationAverage,
        public int $explanationCount,
        public bool $explanationsMet,
    ) {}

    public function allMet(): bool
    {
        return $this->recentAccuracyMet && $this->constructsMet && $this->explanationsMet;
    }
}
