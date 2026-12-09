<?php

declare(strict_types=1);

namespace App\UseCases\Challenges;

use App\Exceptions\ChallengeAlreadyAnsweredException;
use App\Models\ConceptAnswer;
use App\Models\ConceptChallenge;
use App\Repositories\ConceptChallengeRepository;

/**
 * Saves my written answer to a concept challenge; the "why" question comes next (spec, section 4.2).
 */
final class AnswerConceptChallenge
{
    public function __construct(private readonly ConceptChallengeRepository $challenges) {}

    public function execute(ConceptChallenge $challenge, string $answer): ConceptAnswer
    {
        if ($challenge->answer()->exists()) {
            throw new ChallengeAlreadyAnsweredException("Concept challenge {$challenge->id} was already answered.");
        }

        return $this->challenges->saveAnswer($challenge, $answer);
    }
}
