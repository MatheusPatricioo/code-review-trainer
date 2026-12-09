<?php

declare(strict_types=1);

namespace App\UseCases\Placement;

use App\Repositories\TrainingSettingsRepository;
use App\Data\TechnicalProfile;
use App\Enums\PlacementStatus;
use App\Models\PlacementTest;
use App\Repositories\PlacementTestRepository;

/**
 * Without a resume: I type the technical list myself (spec, section 4.4).
 */
final class StartManualPlacement
{
    public function __construct(
        private readonly PlacementTestRepository $placements,
        private readonly TrainingSettingsRepository $settings,
    ) {}

    public function execute(): PlacementTest
    {
        return $this->placements->create($this->settings->current()->track, PlacementStatus::ReviewingTechnologies, new TechnicalProfile([], null, []));
    }
}
