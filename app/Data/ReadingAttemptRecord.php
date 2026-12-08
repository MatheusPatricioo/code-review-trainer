<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\ReadingExerciseType;

/**
 * One evaluated reading attempt (no warm-ups), as the progress calculations see it.
 */
final readonly class ReadingAttemptRecord
{
    public function __construct(
        public ReadingExerciseType $type,
        public string $construct,
        public bool $isCorrect,
        public int $durationSeconds,
    ) {}
}
