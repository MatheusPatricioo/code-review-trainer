<?php

declare(strict_types=1);

namespace App\UseCases\Git;

use App\Contracts\GitHostingClient;
use App\Exceptions\GitHostingException;
use App\Models\Exercise;
use App\Repositories\ExerciseRepository;
use App\Services\Git\ExerciseRepositoryFiles;

/**
 * Spec 3.2.1: creates the base branch with the code of the exercise. From there on the branch, the commits and the
 * pull request are mine to make.
 */
final class PrepareExerciseInGit
{
    public function __construct(
        private readonly GitHostingClient $git,
        private readonly ExerciseRepositoryFiles $files,
        private readonly ExerciseRepository $exercises,
    ) {}

    /**
     * @throws GitHostingException
     */
    public function execute(Exercise $exercise): void
    {
        // Preparing again would start the base branch over, under my open pull request.
        if ($exercise->git_branch !== null) {
            return;
        }

        $branch = $this->files->branch($exercise);
        $this->git->prepareExerciseBranch($branch, $this->files->files($exercise), "chore: add exercise {$exercise->id}");
        $this->exercises->moveToGit($exercise, $branch);
    }
}
