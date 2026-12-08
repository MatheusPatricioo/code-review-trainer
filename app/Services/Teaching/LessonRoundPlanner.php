<?php

declare(strict_types=1);

namespace App\Services\Teaching;

use App\Data\ExerciseSlot;
use App\Enums\ExerciseType;

/**
 * Plans a round of a lesson in PHP (spec, section 7, items 4 and 6): the kinds come from config/teaching.php and
 * the difficulty climbs from a few steps below the failed pull request up to its difficulty, never going down.
 */
final class LessonRoundPlanner
{
    /**
     * @return list<ExerciseSlot>
     */
    public function plan(int $failedDifficulty, bool $misreadCode): array
    {
        $types = array_map(fn (string $type): ExerciseType => ExerciseType::from($type), config('teaching.round_types'));

        if ($misreadCode) {
            $types = $this->withReadingExercise($types);
        }

        $count = count($types);
        $start = max(1, $failedDifficulty - (int) config('teaching.ramp_steps_below'));
        $slots = [];

        foreach ($types as $index => $type) {
            $progress = $count === 1 ? 1.0 : $index / ($count - 1);
            $slots[] = new ExerciseSlot($index + 1, $type, $start + (int) round(($failedDifficulty - $start) * $progress));
        }

        return $slots;
    }

    /**
     * @param  list<ExerciseType>  $types
     * @return list<ExerciseType>
     */
    private function withReadingExercise(array $types): array
    {
        foreach ($types as $index => $type) {
            if (! $type->isCode()) {
                $types[$index] = ExerciseType::Reading;

                break;
            }
        }

        return $types;
    }
}
