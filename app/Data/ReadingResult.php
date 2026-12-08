<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\ReadingExerciseType;

/**
 * One evaluated training attempt, as the passing criteria see it.
 */
final readonly class ReadingResult
{
    public function __construct(
        public string $construct,
        public ReadingExerciseType $type,
        public bool $isCorrect,
        public ?float $score,
    ) {}
}
