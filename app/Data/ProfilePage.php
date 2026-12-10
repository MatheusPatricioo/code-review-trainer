<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\SkillArea;
use App\Models\UserProfile;

/**
 * Everything the profile page shows (spec, section 8.6, screen 10).
 */
final readonly class ProfilePage
{
    /**
     * @param  array{area: SkillArea, gain: int}|null  $mostImproved
     * @param  list<SkillAreaDetails>  $areas
     * @param  list<LevelActivity>  $activities
     * @param  list<CalibrationRow>  $calibration
     */
    public function __construct(
        public UserProfile $profile,
        public SkillProfile $current,
        public ?SkillProfile $overlay,
        public ?string $overlayLabel,
        public ?array $mostImproved,
        public array $areas,
        public array $activities,
        public bool $hasPlacement,
        public array $calibration,
    ) {}
}
