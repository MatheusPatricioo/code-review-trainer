<?php

declare(strict_types=1);

namespace App\Services\Teaching;

use App\Data\ExerciseFormatDecision;
use App\Data\ExerciseFormatHistory;
use App\Enums\ExerciseFormat;
use App\Enums\Level;
use App\Models\Exercise;

/**
 * Feature 12: the format a code exercise opens in, and why. Pure PHP, apart from the screens:
 * - it starts at the default of the level and continues in the format of the last exercise;
 * - 3 right in a row in a format make the next one harder;
 * - 2 wrong in a row offer an easier one (never imposed);
 * - a concept solved with blocks or help comes back in a harder format, to confirm it was learned.
 */
final class ExerciseFormatPlanner
{
    private const int RIGHT_IN_A_ROW_TO_CLIMB = 3;

    private const int WRONG_IN_A_ROW_TO_OFFER_EASIER = 2;

    public function decide(Exercise $exercise, Level $level, ExerciseFormatHistory $history): ExerciseFormatDecision
    {
        $recent = $history->recentOfLevel;
        $wanted = ($recent[0] ?? null)?->format ?? ExerciseFormat::defaultFor($level);
        $reason = null;

        $streak = array_slice($recent, 0, self::RIGHT_IN_A_ROW_TO_CLIMB);
        $climbs = count($streak) === self::RIGHT_IN_A_ROW_TO_CLIMB
            && array_filter($streak, fn ($outcome): bool => ! $outcome->right || $outcome->format !== $wanted) === [];

        if ($climbs && $wanted->harder() !== null) {
            $wanted = $wanted->harder();
            $reason = 'Desafio aumentou: você acertou '.self::RIGHT_IN_A_ROW_TO_CLIMB.' seguidas.';
        }

        $concept = $history->lastOfConcept;
        $confirm = $concept !== null && $concept->usedSupport() ? $concept->format->harder() : null;

        if ($confirm !== null && $confirm->isHarderThan($wanted)) {
            $wanted = $confirm;
            $support = $concept->format === ExerciseFormat::Blocks ? 'blocos' : 'ajuda';
            $reason = "Para confirmar que aprendeu: da última vez neste conceito você usou {$support}, agora vai sem esse apoio.";
        }

        $format = $this->closestTo($exercise, $wanted);

        if ($format !== $wanted) {
            $reason = "Este exercício não tem o formato {$wanted->label()}: ele vem em {$format->label()}.";
        } elseif ($reason === null && $history->last !== null && $history->last->format !== $format) {
            $reason = "Formato do seu nível: {$format->label()}.";
        }

        $lastWrong = array_slice($recent, 0, self::WRONG_IN_A_ROW_TO_OFFER_EASIER);
        $easier = $format->easier();
        $offerEasier = count($lastWrong) === self::WRONG_IN_A_ROW_TO_OFFER_EASIER
            && array_filter($lastWrong, fn ($outcome): bool => ! $outcome->wrong) === []
            && $easier !== null
            && $this->canShow($exercise, $easier);

        return new ExerciseFormatDecision($format, $reason, $offerEasier);
    }

    public function canShow(Exercise $exercise, ExerciseFormat $format): bool
    {
        return match ($format) {
            ExerciseFormat::Blocks => ! empty($exercise->parsons_blocks),
            ExerciseFormat::Gaps => ! empty($exercise->gap_lines),
            ExerciseFormat::Skeleton => ! empty($exercise->skeleton_code),
            ExerciseFormat::Free => true,
        };
    }

    /**
     * The closest format the exercise has the scaffolding for: easier ones first, then harder ones.
     */
    private function closestTo(Exercise $exercise, ExerciseFormat $wanted): ExerciseFormat
    {
        for ($format = $wanted; $format !== null; $format = $format->easier()) {
            if ($this->canShow($exercise, $format)) {
                return $format;
            }
        }

        for ($format = $wanted->harder(); $format !== null; $format = $format->harder()) {
            if ($this->canShow($exercise, $format)) {
                return $format;
            }
        }

        return ExerciseFormat::Free;
    }
}
