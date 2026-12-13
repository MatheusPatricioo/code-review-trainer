<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\ExerciseFormat;
use App\Models\Exercise;

/**
 * Feature 12: how a finished code exercise went, for the format of the next one.
 */
final readonly class ExerciseOutcome
{
    public function __construct(
        public ExerciseFormat $format,
        // Right within the attempts that count and without help: the only right that makes the format harder.
        public bool $right,
        // Ended wrong (out of attempts or the answer key opened).
        public bool $wrong,
        public bool $usedHelp,
    ) {}

    /**
     * A finished code exercise shown in a format.
     */
    public static function of(Exercise $exercise, int $maxAttemptsToCount): self
    {
        return new self(
            $exercise->format ?? ExerciseFormat::Free,
            right: $exercise->is_correct === true && $exercise->help_step === 0 && $exercise->attempts <= $maxAttemptsToCount,
            wrong: $exercise->is_correct === false,
            usedHelp: $exercise->help_step > 0,
        );
    }

    public function usedSupport(): bool
    {
        return $this->format === ExerciseFormat::Blocks || $this->usedHelp;
    }
}
