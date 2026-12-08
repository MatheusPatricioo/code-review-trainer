<?php

declare(strict_types=1);

namespace App\Data;

/**
 * The difficulty inside the level and the current streak: passes in a row (positive) or failures in a row (negative).
 */
final readonly class DifficultyState
{
    public function __construct(
        public int $difficulty,
        public int $streak,
    ) {}
}
