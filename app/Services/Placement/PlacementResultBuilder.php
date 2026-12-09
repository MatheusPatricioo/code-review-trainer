<?php

declare(strict_types=1);

namespace App\Services\Placement;

use App\Data\PlacementAnswerResult;
use App\Data\PlacementDecision;
use App\Data\PlacementResult;
use App\Data\SkillResult;
use App\Enums\SkillArea;
use App\Enums\Track;
use App\Services\Profile\SkillProfileCalculator;
use Carbon\CarbonImmutable;

/**
 * The placement result (spec 4.4), in PHP: strengths and weaknesses by skill area, the reason of the decision round by
 * round, and the skill profile of the answers (each area gets its share of right answers, from 0 to 100).
 */
final class PlacementResultBuilder
{
    // An area with at least half of its answers right is a strength; below that, a weakness.
    private const int STRENGTH_FROM = 50;

    public function __construct(private readonly SkillProfileCalculator $calculator) {}

    /**
     * @param  list<PlacementAnswerResult>  $answers
     */
    public function build(Track $track, array $answers, PlacementDecision $decision): PlacementResult
    {
        $now = CarbonImmutable::now();
        $profile = $this->calculator->calculate(
            array_map(fn (PlacementAnswerResult $answer): SkillResult => new SkillResult(
                $track,
                $answer->domain,
                $answer->isCorrect ? 100.0 : 0.0,
                $now,
            ), $answers),
            $now,
        );

        $strengths = [];
        $weaknesses = [];

        foreach (SkillArea::cases() as $area) {
            $value = $profile->valueOf($area);

            if ($value === null) {
                continue;
            }

            if ($value >= self::STRENGTH_FROM) {
                $strengths[] = $area->label();
            } else {
                $weaknesses[] = $area->label();
            }
        }

        return new PlacementResult($strengths, $weaknesses, $this->reason($answers, $decision), $profile);
    }

    /**
     * @param  list<PlacementAnswerResult>  $answers
     */
    private function reason(array $answers, PlacementDecision $decision): string
    {
        $lines = [];
        $rounds = [];

        foreach ($answers as $answer) {
            $rounds[$answer->round]['level'] = $answer->level;
            $rounds[$answer->round]['total'] = ($rounds[$answer->round]['total'] ?? 0) + 1;
            $rounds[$answer->round]['correct'] = ($rounds[$answer->round]['correct'] ?? 0) + ($answer->isCorrect ? 1 : 0);
        }

        ksort($rounds);

        foreach ($rounds as $number => $round) {
            $lines[] = "Rodada {$number} ({$round['level']->value}): {$round['correct']} de {$round['total']} certas.";
        }

        $lines[] = "Começa no {$decision->startingLevel?->value}, dificuldade {$decision->startingDifficulty}: {$decision->outcome->explanation()}.";

        return implode("\n", $lines);
    }
}
