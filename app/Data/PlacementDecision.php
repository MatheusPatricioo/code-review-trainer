<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\Level;
use App\Enums\PlacementOutcome;

/**
 * What the placement rules decide after a round: where I start, or one more round of a lower level.
 */
final readonly class PlacementDecision
{
    private function __construct(
        public PlacementOutcome $outcome,
        public ?Level $startingLevel,
        public ?int $startingDifficulty,
        public ?Level $nextRoundLevel,
    ) {}

    public static function startAt(PlacementOutcome $outcome, Level $level, int $difficulty): self
    {
        return new self($outcome, $level, $difficulty, null);
    }

    public static function askRoundOf(Level $level): self
    {
        return new self(PlacementOutcome::MostWrong, null, null, $level);
    }

    public function isFinal(): bool
    {
        return $this->startingLevel !== null;
    }
}
