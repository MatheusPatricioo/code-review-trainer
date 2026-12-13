<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\ExerciseFormat;

/**
 * How one exercise of a round ended, as the mastery rule sees it.
 */
final readonly class ExerciseResult
{
    public function __construct(
        public bool $isCorrect,
        public int $attempts,
        // Feature 12, code exercises: the format it was shown in, the help used and the default format of the level.
        public ?ExerciseFormat $format = null,
        public int $helpStep = 0,
        public ?ExerciseFormat $levelFormat = null,
    ) {}
}
