<?php

declare(strict_types=1);

namespace App\Data;

/**
 * What the independent validator said about a generated teaching exercise.
 */
final readonly class ExerciseVerdict
{
    public function __construct(
        public bool $approved,
        public string $problems,
        public string $checkedBy,
    ) {}
}
