<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\ExerciseType;

/**
 * One place in the round of a lesson: its order, the kind of exercise and its difficulty on the ramp.
 */
final readonly class ExerciseSlot
{
    public function __construct(
        public int $position,
        public ExerciseType $type,
        public int $difficulty,
    ) {}
}
