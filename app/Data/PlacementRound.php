<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\Level;

/**
 * The result of one round of placement questions.
 */
final readonly class PlacementRound
{
    public function __construct(
        public int $number,
        public Level $level,
        public int $total,
        public int $correct,
    ) {}

    public function ratio(): float
    {
        return $this->total === 0 ? 0.0 : $this->correct / $this->total;
    }
}
