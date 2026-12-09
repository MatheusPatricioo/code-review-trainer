<?php

declare(strict_types=1);

namespace App\UseCases\Challenges;

use App\Enums\ConceptAnswerStatus;
use App\Exceptions\ChallengeAlreadyAnsweredException;
use App\Jobs\EvaluateConceptAnswerJob;
use App\Models\ConceptAnswer;
use App\Repositories\ConceptChallengeRepository;

/**
 * Saves my answer to the "why" question of a concept challenge and sends both answers to evaluation.
 */
final class AnswerWhyQuestion
{
    public function __construct(private readonly ConceptChallengeRepository $challenges) {}

    public function execute(ConceptAnswer $answer, string $whyAnswer): void
    {
        if ($answer->status !== ConceptAnswerStatus::AwaitingWhyAnswer) {
            throw new ChallengeAlreadyAnsweredException("The why question of concept answer {$answer->id} was already answered.");
        }

        $this->challenges->saveWhyAnswer($answer, $whyAnswer);

        EvaluateConceptAnswerJob::dispatch($answer->id);
    }
}
