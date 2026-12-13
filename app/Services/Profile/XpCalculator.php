<?php

declare(strict_types=1);

namespace App\Services\Profile;

use App\Data\XpAward;
use App\Enums\ExerciseFormat;
use App\Enums\XpReason;

/**
 * How much XP each result is worth (spec, section 8.8). All the values come from config/xp.php.
 */
final class XpCalculator
{
    private const float MAX_SCORE = 10.0;

    /**
     * @param  array{pass_from: float, neutral_from: float, gain_min: int, gain_max: int, loss: int}  $review
     * @param  array{gain_increase_per_step: float, loss_reduction_per_step: float}  $difficulty
     * @param  array{clean_approval: int, exercise_solved: int, lesson_mastered: int, level_exam_passed: int}  $bonuses
     * @param  array<string, float>  $exerciseFormatMultipliers  by App\Enums\ExerciseFormat value
     */
    public function __construct(
        private readonly array $review,
        private readonly array $difficulty,
        private readonly array $bonuses,
        private readonly array $exerciseFormatMultipliers = [],
    ) {}

    /**
     * Gain on a passed review (more for a higher score), neutral in the middle, loss on a failed one. A higher difficulty
     * gives more on a gain and takes less on a loss. A clean approval adds a bonus to a passed review.
     */
    public function forReview(float $finalScore, int $difficulty, bool $cleanApproval): XpAward
    {
        return $this->forScore($finalScore, $difficulty, $cleanApproval ? $this->bonuses['clean_approval'] : 0, XpReason::ReviewPassed, XpReason::ReviewNeutral, XpReason::ReviewFailed);
    }

    /**
     * A concept challenge answer of the AI track follows the same bands as a review, without the clean approval bonus.
     */
    public function forConceptAnswer(float $finalScore, int $difficulty): XpAward
    {
        return $this->forScore($finalScore, $difficulty, 0, XpReason::ChallengePassed, XpReason::ChallengeNeutral, XpReason::ChallengeFailed);
    }

    private function forScore(float $finalScore, int $difficulty, int $bonus, XpReason $passed, XpReason $neutral, XpReason $failed): XpAward
    {
        $steps = max(0, $difficulty - 1);

        if ($finalScore >= $this->review['pass_from']) {
            $progress = ($finalScore - $this->review['pass_from']) / (self::MAX_SCORE - $this->review['pass_from']);
            $base = $this->review['gain_min'] + min(1.0, $progress) * ($this->review['gain_max'] - $this->review['gain_min']);
            $gain = (int) round($base * (1 + $this->difficulty['gain_increase_per_step'] * $steps));

            return new XpAward($gain + $bonus, $passed, $bonus);
        }

        if ($finalScore >= $this->review['neutral_from']) {
            return new XpAward(0, $neutral);
        }

        $reduction = max(0.0, 1 - $this->difficulty['loss_reduction_per_step'] * $steps);

        return new XpAward(-(int) round($this->review['loss'] * $reduction), $failed);
    }

    /**
     * A solved exercise gives a little XP, more for writing than for blocks (feature 12); the help used is taken from
     * it, even below zero. A wrong exercise without help takes nothing.
     */
    public function forExercise(bool $isCorrect, ?ExerciseFormat $format = null, int $helpXpSpent = 0): ?XpAward
    {
        $multiplier = $format === null ? 1.0 : (float) ($this->exerciseFormatMultipliers[$format->value] ?? 1.0);
        $gain = $isCorrect ? (int) round($this->bonuses['exercise_solved'] * $multiplier) : 0;
        $amount = $gain - $helpXpSpent;

        if ($amount === 0 && ! $isCorrect) {
            return null;
        }

        return new XpAward($amount, $amount < 0 ? XpReason::ExerciseHelpUsed : XpReason::ExerciseSolved);
    }

    public function forLessonMastered(): XpAward
    {
        return new XpAward($this->bonuses['lesson_mastered'], XpReason::LessonMastered);
    }

    /**
     * A passed exam gives a big bonus; a failed one takes nothing (null: nothing to record).
     */
    public function forLevelExam(bool $passed): ?XpAward
    {
        return $passed ? new XpAward($this->bonuses['level_exam_passed'], XpReason::LevelExamPassed) : null;
    }

    /**
     * The balance after an award: never below zero, so losing XP never digs a hole (and never demotes).
     */
    public function balanceAfter(int $balance, XpAward $award): int
    {
        return max(0, $balance + $award->amount);
    }
}
