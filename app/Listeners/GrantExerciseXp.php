<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\XpSource;
use App\Events\ExerciseAnswered;
use App\Repositories\TrainingSettingsRepository;
use App\Services\Profile\XpCalculator;
use App\UseCases\Profile\GrantXp;

/**
 * A solved teaching exercise gives a little XP; a wrong answer takes nothing (spec, section 8.8).
 */
final class GrantExerciseXp
{
    public function __construct(
        private readonly XpCalculator $calculator,
        private readonly GrantXp $grantXp,
        private readonly TrainingSettingsRepository $settings,
    ) {}

    public function handle(ExerciseAnswered $event): void
    {
        $exercise = $event->exercise;
        $award = $this->calculator->forExercise((bool) $exercise->is_correct, $exercise->format, (int) $exercise->help_xp_spent);

        if ($award === null) {
            return;
        }

        $settings = $this->settings->current();
        $this->grantXp->execute($settings->track, $settings->currentLevel(), XpSource::Exercise, $event->exercise->id, $award);
    }
}
