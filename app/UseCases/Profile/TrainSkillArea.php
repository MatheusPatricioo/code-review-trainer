<?php

declare(strict_types=1);

namespace App\UseCases\Profile;

use App\Enums\SkillArea;
use App\Repositories\TrainingSettingsRepository;
use InvalidArgumentException;

/**
 * "Train this area" on the profile (spec, section 8.6): the focus mode keeps only the domains of the area.
 */
final class TrainSkillArea
{
    public function __construct(private readonly TrainingSettingsRepository $settings) {}

    public function execute(SkillArea $area): void
    {
        if ($area->domains() === []) {
            throw new InvalidArgumentException("The {$area->value} area has no domains to train yet.");
        }

        $this->settings->changeFocus($this->settings->current(), $area->domains());
    }
}
