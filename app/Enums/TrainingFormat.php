<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * What the next training item is. The main track always uses pull requests; the AI track mixes the three (spec, section 4.2).
 */
enum TrainingFormat: string
{
    case Concept = 'concept';
    case Scenario = 'scenario';
    case PullRequest = 'pull_request';

    public function challengeType(): ?ChallengeType
    {
        return match ($this) {
            self::Concept => ChallengeType::Concept,
            self::Scenario => ChallengeType::Scenario,
            self::PullRequest => null,
        };
    }
}
