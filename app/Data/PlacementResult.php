<?php

declare(strict_types=1);

namespace App\Data;

/**
 * What the placement result shows (spec 4.4): strengths, weaknesses and the reason, plus the profile for the
 * placement snapshot (the baseline of my evolution).
 */
final readonly class PlacementResult
{
    /**
     * @param  list<string>  $strengths
     * @param  list<string>  $weaknesses
     */
    public function __construct(
        public array $strengths,
        public array $weaknesses,
        public string $reason,
        public SkillProfile $skillProfile,
    ) {}
}
