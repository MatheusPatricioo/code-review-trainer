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
    public function __construct(
        private readonly CodeRunner $codeRunner,
        private readonly ParsonsBlocks $parsons,
        private readonly GapLines $gaps,
    ) {}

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

        return $this->problemWithBlocks($exercise) ?? $this->problemWithGaps($exercise) ?? $this->problemWithSkeleton($exercise);
    }

    /**
     * Feature 12: the skeleton is valid PHP and does not solve the exercise yet.
     */
    private function problemWithSkeleton(GeneratedTeachingExercise $exercise): ?string
    {
        $skeleton = (string) $exercise->skeletonCode;

        if (! $this->codeRunner->lint($skeleton)->succeeded()) {
            return 'The skeleton is not valid PHP.';
        }

        if ($this->stillRight($exercise, $skeleton)) {
            return 'The skeleton already solves the exercise: it must leave the bodies to write.';
        }

        return null;
    }

    /**
     * Feature 12: the gap lines are lines of code, and they matter: without them the code is wrong.
     */
    private function problemWithGaps(GeneratedTeachingExercise $exercise): ?string
    {
        $problem = $this->gaps->problemWith($exercise->solution, $exercise->gapLines);

        if ($problem !== null) {
            return $problem;
        }

        if ($this->stillRight($exercise, $this->gaps->fill($exercise->solution, $exercise->gapLines, []))) {
            return 'The gap lines do not matter: the code still passes without them.';
        }

        return null;
    }

    /**
     * Feature 12: the blocks rebuild the solution, and every false block really makes it wrong. Checked by running it,
     * never by asking an LLM.
     */
    private function problemWithBlocks(GeneratedTeachingExercise $exercise): ?string
    {
        $problem = $this->parsons->problemWith($exercise->solution, $exercise->blocks, $exercise->distractorBlocks);

        if ($problem !== null) {
            return $problem;
        }

        foreach ($exercise->distractorBlocks as $index => $distractor) {
            $withFalseBlock = $this->parsons->codeWith($exercise->blocks, [$distractor['replaces'] => $distractor['code']]);

            if ($this->stillRight($exercise, $withFalseBlock)) {
                return 'The false block '.($index + 1).' is not wrong: the code still passes with it.';
            }
        }

        return null;
    }

    private function stillRight(GeneratedTeachingExercise $exercise, string $code): bool
    {
        if ($exercise->slot->type !== ExerciseType::WriteTest) {
            return $this->codeRunner->runTests($code, (string) $exercise->hiddenTests)->succeeded();
        }

        // A test is still right when it catches the bug (fails with the buggy code) and passes with the fixed code.
        return ! $this->codeRunner->runTests((string) $exercise->startingCode, $code)->succeeded()
            && $this->codeRunner->runTests((string) $exercise->fixedCode, $code)->succeeded();
    }

    private function describe(CodeRunResult $result): string
    {
        return $result->timedOut
            ? 'it went over the time limit.'
            : mb_substr(trim($result->output."\n".$result->errorOutput), 0, 800);
    }
}
