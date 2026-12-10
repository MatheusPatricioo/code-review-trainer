<?php

declare(strict_types=1);

namespace App\UseCases\Challenges;

use App\Enums\ChallengeType;
use App\Models\ConceptChallenge;
use App\Repositories\ConceptChallengeRepository;
use App\Repositories\TrainingSettingsRepository;

/**
 * While I wait: a ready challenge of the type already drawn, for my level. Never starts a generation, so polling the
 * waiting page does not pile up generations between the validator's attempts.
 */
final class FindConceptChallengeForTraining
{
    public function __construct(
        private readonly ConceptChallengeRepository $challenges,
        private readonly TrainingSettingsRepository $settings,
    ) {}

    public function execute(ChallengeType $type): ?ConceptChallenge
    {
        $settings = $this->settings->current();

        return $this->challenges->nextReady($settings->currentLevel(), $type, $settings->difficulty);
    }
}
