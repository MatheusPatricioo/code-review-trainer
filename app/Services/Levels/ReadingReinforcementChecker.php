<?php

declare(strict_types=1);

namespace App\Services\Levels;

/**
 * Reinforcement after a failed reading exam (feature 7 decision): for each failed construct, at least minCorrect right
 * answers among its last "window" exercises.
 */
final class ReadingReinforcementChecker
{
    public function __construct(
        private readonly int $window,
        private readonly int $minCorrect,
    ) {}

    /**
     * @param  list<bool>  $results  the answers on the construct since the exam, oldest first
     */
    public function isDone(array $results): bool
    {
        return count($results) >= $this->window && $this->correctInWindow($results) >= $this->minCorrect;
    }

    /**
     * How many more right answers the construct needs, at best.
     *
     * @param  list<bool>  $results
     */
    public function correctMissing(array $results): int
    {
        return max(0, $this->minCorrect - $this->correctInWindow($results));
    }

    /**
     * @param  list<bool>  $results
     */
    private function correctInWindow(array $results): int
    {
        return count(array_filter(array_slice($results, -$this->window)));
    }
}
