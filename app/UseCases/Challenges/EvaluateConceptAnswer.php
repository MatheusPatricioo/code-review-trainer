<?php

declare(strict_types=1);

namespace App\UseCases\Challenges;

use App\Events\ConceptAnswerEvaluated;
use App\Models\ConceptAnswer;
use App\Repositories\ConceptChallengeRepository;
use App\Services\Challenges\ConceptAnswerScorer;

/**
 * Evaluates my answer to a concept challenge: the validator judges the meaning, PHP calculates the scores.
 */
final class EvaluateConceptAnswer
{
    public function __construct(
        private readonly JudgeConceptAnswer $judgeAnswer,
        private readonly ConceptAnswerScorer $scorer,
        private readonly ConceptChallengeRepository $challenges,
    ) {}

    public function execute(ConceptAnswer $answer): void
    {
        $judgement = $this->judgeAnswer->execute($answer);
        $score = $this->scorer->score(count($answer->challenge->answerKey()->keyPoints), $judgement);

        $this->challenges->saveEvaluation($answer, $judgement, $score);

        ConceptAnswerEvaluated::dispatch($answer->refresh());
    }
}
