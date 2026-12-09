<?php

declare(strict_types=1);

namespace App\Services\Placement;

use App\Data\TechnicalProfile;
use App\Enums\Level;
use App\Enums\Track;

/**
 * The level of the first placement round. Main track: the declared seniority (dev_1 when the list does not say).
 * AI track: ai_applied with some AI experience in the list, ai_fundamentals without it.
 */
final class FirstRoundLevel
{
    public function __construct(private readonly AiTechnologyFilter $aiTechnologyFilter) {}

    public function for(Track $track, TechnicalProfile $profile): Level
    {
        return match ($track) {
            Track::Main => $profile->declaredLevel?->indicatedLevel() ?? Level::Dev1,
            Track::Ai => $this->aiTechnologyFilter->hasAiExperience($profile) ? Level::AiApplied : Level::AiFundamentals,
        };
    }
}
