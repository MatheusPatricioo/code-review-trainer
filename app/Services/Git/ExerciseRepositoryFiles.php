<?php

declare(strict_types=1);

namespace App\Services\Git;

use App\Enums\ExerciseType;
use App\Models\Exercise;

/**
 * Where an exercise lives in the training repository, and what goes there: only the code I start from. Never the
 * solution, the hidden tests, nor the gaps, blocks or skeleton made from the solution.
 */
final class ExerciseRepositoryFiles
{
    public function branch(Exercise $exercise): string
    {
        return "exercise/{$exercise->id}";
    }

    /**
     * The file I change: the code to fix or complete, or my test.
     */
    public function answerPath(Exercise $exercise): string
    {
        return "exercises/{$exercise->id}/answer.php";
    }

    /**
     * Write a test: the buggy code under test, only to read.
     */
    public function codePath(Exercise $exercise): ?string
    {
        return $exercise->type === ExerciseType::WriteTest ? "exercises/{$exercise->id}/code.php" : null;
    }

    /**
     * @return array<string, string>
     */
    public function files(Exercise $exercise): array
    {
        $codePath = $this->codePath($exercise);

        return $codePath === null
            ? [$this->answerPath($exercise) => (string) $exercise->starting_code]
            : [$codePath => (string) $exercise->starting_code, $this->answerPath($exercise) => "<?php\n\n// Write your test here.\n"];
    }
}
