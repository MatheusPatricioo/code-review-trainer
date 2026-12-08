<?php

declare(strict_types=1);

namespace App\Services\Levels;

use App\Data\DifficultyState;

/**
 * Adaptive difficulty inside the level (spec, section 4.3): up after passes in a row, down after failures in a row.
 * The streak starts again after each change, so one more pass does not raise it again.
 */
final class DifficultyAdjuster
{
    public function __construct(
        private readonly int $raiseAfterPasses,
        private readonly int $lowerAfterFailures,
        private readonly int $minDifficulty,
        private readonly int $maxDifficulty,
    ) {}

    public function afterReview(DifficultyState $state, bool $passed): DifficultyState
    {
        $streak = $passed ? max(0, $state->streak) + 1 : min(0, $state->streak) - 1;

        if ($streak >= $this->raiseAfterPasses) {
            return new DifficultyState(min($this->maxDifficulty, $state->difficulty + 1), 0);
        }

        if (-$streak >= $this->lowerAfterFailures) {
            return new DifficultyState(max($this->minDifficulty, $state->difficulty - 1), 0);
        }

        return new DifficultyState($state->difficulty, $streak);
    }
}
