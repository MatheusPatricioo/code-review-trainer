<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\XpSource;
use App\Events\ConceptAnswerEvaluated;
use App\Repositories\TrainingSettingsRepository;
use App\Services\Profile\XpCalculator;
use App\UseCases\Profile\GrantXp;

/**
 * Every evaluated concept answer of the AI track gains, keeps or loses XP on the bar of my current level (spec, section 8.8).
 */
final class GrantConceptAnswerXp
{
    public function __construct(
        private readonly XpCalculator $calculator,
        private readonly GrantXp $grantXp,
        private readonly TrainingSettingsRepository $settings,
    ) {}

    public function handle(ConceptAnswerEvaluated $event): void
    {
        $answer = $event->answer;
        $settings = $this->settings->current();

        $this->grantXp->execute(
            $settings->track,
            $settings->currentLevel(),
            XpSource::ConceptAnswer,
            $answer->id,
            $this->calculator->forConceptAnswer((float) $answer->final_score, $answer->challenge->difficulty),
        );
    }
}
