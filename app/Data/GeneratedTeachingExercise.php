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
        // Feature 12, code exercises only: the solution in blocks (in order, without "<?php"), the false blocks and a hint.
        /** @var list<string> */
        public array $blocks = [],
        /** @var list<array{code: string, replaces: int}> */
        public array $distractorBlocks = [],
        public ?string $hint = null,
        /** @var list<int> key lines of the solution for the gaps format, from 1 */
        public array $gapLines = [],
        // The solution with only the signatures and the structure, for the skeleton format.
        public ?string $skeletonCode = null,
    ) {}
}
