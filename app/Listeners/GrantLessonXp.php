<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\XpSource;
use App\Events\LessonMastered;
use App\Repositories\TrainingSettingsRepository;
use App\Services\Profile\XpCalculator;
use App\UseCases\Profile\GrantXp;

/**
 * Mastering a topic in the teaching mode gives a bonus (spec, section 8.8).
 */
final class GrantLessonXp
{
    public function __construct(
        private readonly XpCalculator $calculator,
        private readonly GrantXp $grantXp,
        private readonly TrainingSettingsRepository $settings,
    ) {}

    public function handle(LessonMastered $event): void
    {
        $settings = $this->settings->current();

        $this->grantXp->execute($settings->track, $settings->currentLevel(), XpSource::Lesson, $event->lesson->id, $this->calculator->forLessonMastered());
    }
}
