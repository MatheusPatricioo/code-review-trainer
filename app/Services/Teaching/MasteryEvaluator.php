<?php

declare(strict_types=1);

namespace App\Services\Teaching;

use App\Data\ExerciseResult;

/**
 * Whether I mastered the topic in a round of exercises (spec, section 7, item 7), in PHP with the values of
 * config/teaching.php: enough right answers, the last ones in a row. Right = solved within the counted attempts.
 */
final class MasteryEvaluator
{
    /**
     * @param  list<ExerciseResult>  $results  the exercises of the round, in order
     */
    public function isMastered(array $results): bool
    {
        $rules = config('teaching.mastery');
        $rights = array_map($this->countsAsRight(...), $results);

        $lastOnes = array_slice($rights, -$rules['final_streak']);

        return count(array_filter($rights)) >= $rules['required_correct']
            && count($lastOnes) === $rules['final_streak']
            && ! in_array(false, $lastOnes, true);
    }

    public function countsAsRight(ExerciseResult $result): bool
    {
        return $result->isCorrect && $result->attempts <= (int) config('teaching.mastery.max_attempts_to_count');
    }
}
