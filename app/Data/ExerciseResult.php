<?php

declare(strict_types=1);

namespace App\Data;

/**
 * How one exercise of a round ended, as the mastery rule sees it.
 */
final readonly class ExerciseResult
{
    public function __construct(
        public bool $isCorrect,
        public int $attempts,
    ) {}
}
