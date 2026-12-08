<?php

declare(strict_types=1);

namespace App\Services\Teaching;

use App\Models\Exercise;
use App\Models\Lesson;

/**
 * Writes, for a prompt, the exercises of a round I did not get right: what was asked, my last answer,
 * the correction and the reference solution.
 */
final class MissedExercisesDescriber
{
    /**
     * @param  list<Exercise>  $missed
     */
    public function describe(Lesson $lesson, int $round, array $missed): string
    {
        $parts = ["Topic: {$lesson->domain} / {$lesson->topic}. In round {$round} of the lesson, the trainee did not master these exercises:"];

        foreach ($missed as $exercise) {
            $parts[] = "Exercise {$exercise->position} ({$exercise->type->value}, difficulty {$exercise->difficulty}), {$exercise->attempts} attempt(s):\n"
                ."Statement: {$exercise->statement}\n"
                ."Trainee's last answer:\n".($exercise->answer ?? '(none)')."\n"
                .'Correction: '.($exercise->feedback ?? '(none)')."\n"
                ."Reference solution:\n".($exercise->solution ?? $exercise->readingExercise?->expected_answer ?? '(none)');
        }

        return implode("\n\n", $parts);
    }
}
