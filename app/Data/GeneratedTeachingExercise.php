<?php

declare(strict_types=1);

namespace App\Data;

/**
 * A teaching exercise as the generator wrote it, before the code-runner and the validator check it.
 * write_test: startingCode is the buggy code, fixedCode the corrected one and solution the reference test.
 */
final readonly class GeneratedTeachingExercise
{
    public function __construct(
        public ExerciseSlot $slot,
        public string $statement,
        public ?string $startingCode,
        public ?string $hiddenTests,
        public string $solution,
        public ?string $fixedCode,
        public string $generatedBy,
    ) {}
}
