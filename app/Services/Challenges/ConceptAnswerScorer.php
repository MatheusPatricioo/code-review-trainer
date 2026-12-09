<?php

declare(strict_types=1);

namespace App\Services\Challenges;

use App\Data\ConceptAnswerJudgement;
use App\Data\ConceptAnswerScore;

/**
 * Scores an answer to a concept challenge (spec, section 4.2): the share of answer key points covered, then the "why".
 * A technically wrong statement caps the answer score, because a right answer needs a correct explanation.
 */
final class ConceptAnswerScorer
{
    public function __construct(
        private readonly float $answerWeight,
        private readonly float $whyWeight,
        private readonly float $passingScore,
        private readonly float $maxScoreWithWrongStatement,
    ) {}

    public function score(int $keyPointsTotal, ConceptAnswerJudgement $judgement): ConceptAnswerScore
    {
        $answerScore = $this->answerScore($keyPointsTotal, $judgement);
        $whyScore = $judgement->whyVerdict->score();
        $finalScore = round(($answerScore * $this->answerWeight + $whyScore * $this->whyWeight) / ($this->answerWeight + $this->whyWeight), 1);

        return new ConceptAnswerScore($answerScore, $whyScore, $finalScore, $finalScore >= $this->passingScore);
    }

    private function answerScore(int $keyPointsTotal, ConceptAnswerJudgement $judgement): float
    {
        $validCoveredPoints = array_filter(
            array_unique($judgement->coveredKeyPoints),
            fn (int $index): bool => $index >= 0 && $index < $keyPointsTotal,
        );
        $coverageScore = round(count($validCoveredPoints) / max($keyPointsTotal, 1) * 10, 1);

        return $judgement->wrongStatements === [] ? $coverageScore : min($coverageScore, $this->maxScoreWithWrongStatement);
    }
}
