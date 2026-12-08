<?php

declare(strict_types=1);

namespace App\UseCases\Levels;

use App\Enums\Level;
use App\Enums\TrainingMode;
use App\Repositories\TrainingSettingsRepository;

/**
 * Saves the settings page: I may start straight at any level, in either mode (spec, section 4.3).
 */
final class UpdateTrainingSettings
{
    public function __construct(private readonly TrainingSettingsRepository $repository) {}

    /**
     * @param  list<string>  $focusDomains
     */
    public function execute(TrainingMode $mode, Level $level, int $difficulty, array $focusDomains): void
    {
        $this->repository->update($this->repository->current(), $mode, $level, $difficulty, array_values(array_unique($focusDomains)));
    }
}
