<?php

declare(strict_types=1);

namespace App\UseCases\Challenges;

use App\Enums\ConceptAnswerStatus;
use App\Jobs\EvaluateConceptAnswerJob;
use App\Models\ConceptAnswer;
use App\Repositories\ConceptChallengeRepository;

/**
 * "Avaliar de novo" after the evaluation of a concept answer failed. Any other state is left alone.
 */
final class EvaluateConceptAnswerAgain
{
    public function __construct(private readonly ConceptChallengeRepository $challenges) {}

    public function execute(ConceptAnswer $answer): void
    {
        if ($answer->status !== ConceptAnswerStatus::Failed) {
            return;
        }

        $this->challenges->restartEvaluation($answer);

        EvaluateConceptAnswerJob::dispatch($answer->id);
    }
}
