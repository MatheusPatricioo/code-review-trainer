<?php

declare(strict_types=1);

namespace App\Services\Teaching;

use App\Contracts\CodeRunner;
use App\Data\CodeRunResult;
use App\Data\GeneratedTeachingExercise;
use App\Enums\ExerciseType;

/**
 * Who writes does not review: before a code exercise is shown, the code-runner proves the hidden tests
 * fail with the starting code and pass with the solution (write_test: the reference test fails with the buggy code
 * and passes with the fixed one). Returns the problem, or null when it checks out.
 */
final class ExerciseCodeChecker
{
    public function __construct(private readonly CodeRunner $codeRunner) {}

    public function problemWith(GeneratedTeachingExercise $exercise): ?string
    {
        [$brokenCode, $workingCode, $tests] = $exercise->slot->type === ExerciseType::WriteTest
            ? [$exercise->startingCode, $exercise->fixedCode, $exercise->solution]
            : [$exercise->startingCode, $exercise->solution, $exercise->hiddenTests];

        if ($this->codeRunner->runTests((string) $brokenCode, (string) $tests)->succeeded()) {
            return 'The tests pass with the starting code: they do not catch the problem.';
        }

        $withWorkingCode = $this->codeRunner->runTests((string) $workingCode, (string) $tests);

        if (! $withWorkingCode->succeeded()) {
            return 'The tests fail with the solution: '.$this->describe($withWorkingCode);
        }

        return null;
    }

    private function describe(CodeRunResult $result): string
    {
        return $result->timedOut
            ? 'it went over the time limit.'
            : mb_substr(trim($result->output."\n".$result->errorOutput), 0, 800);
    }
}
