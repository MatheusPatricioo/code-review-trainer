<?php

declare(strict_types=1);

namespace App\Services\Placement;

use App\Data\PlacementDecision;
use App\Data\PlacementRound;
use App\Enums\Level;
use App\Enums\PlacementOutcome;
use App\Enums\Track;

/**
 * Adjusting the starting point (spec, section 4.4), in PHP:
 * - most right → start at the level of the round;
 * - partly right → start at that level, at the lightest difficulty;
 * - less → one more round of the level below; below dev_1 come code reading questions, and failing those
 *   means starting at the reading level (spec 4.0). Passing them starts dev_1 at the lightest difficulty.
 *   The AI track has no reading level: missing ai_fundamentals starts there at the lightest difficulty.
 */
final class PlacementRules
{
    public function __construct(
        private readonly float $mostRightRatio,
        private readonly float $partlyRightRatio,
        private readonly int $difficultyWhenMostRight,
        private readonly int $lightestDifficulty,
    ) {}

    public function decide(PlacementRound $round): PlacementDecision
    {
        $ratio = $round->ratio();

        if ($round->level === Level::Reading) {
            return $ratio >= $this->mostRightRatio
                ? PlacementDecision::startAt(PlacementOutcome::ReadingPassed, Level::Dev1, $this->lightestDifficulty)
                : PlacementDecision::startAt(PlacementOutcome::ReadingFailed, Level::Reading, $this->lightestDifficulty);
        }

        if ($ratio >= $this->mostRightRatio) {
            return PlacementDecision::startAt(PlacementOutcome::MostRight, $round->level, $this->difficultyWhenMostRight);
        }

        if ($ratio >= $this->partlyRightRatio) {
            return PlacementDecision::startAt(PlacementOutcome::PartlyRight, $round->level, $this->lightestDifficulty);
        }

        $levelBelow = $round->level->previousWithPullRequests();

        if ($levelBelow !== null) {
            return PlacementDecision::askRoundOf($levelBelow);
        }

        return $round->level->track() === Track::Main
            ? PlacementDecision::askRoundOf(Level::Reading)
            : PlacementDecision::startAt(PlacementOutcome::FirstStageMissed, $round->level, $this->lightestDifficulty);
    }
}
