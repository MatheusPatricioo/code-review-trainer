<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The kinds of teaching exercise (spec, section 7, item 4). Reading reuses an exercise of the reading mode
 * when the mistake came from not understanding what the code does.
 */
enum ExerciseType: string
{
    case FixCode = 'fix_code';
    case CompleteCode = 'complete_code';
    case WriteTest = 'write_test';
    case Concept = 'concept';
    case Reading = 'reading';

    /**
     * I write code in the editor, checked by the code-runner (syntax and hidden tests).
     */
    public function isCode(): bool
    {
        return in_array($this, [self::FixCode, self::CompleteCode, self::WriteTest], true);
    }

    /**
     * My answer is a test: it must fail against the buggy code and pass against the fixed one.
     */
    public function isAnsweredWithTest(): bool
    {
        return $this === self::WriteTest;
    }
}
