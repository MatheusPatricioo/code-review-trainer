<?php

declare(strict_types=1);

namespace App\Http\Presenters\Git;

use App\Data\AuthorGitCommit;
use App\Models\AuthorSubmission;
use App\Models\Exercise;
use App\Models\TrainingSettings;
use App\Services\Git\AuthorWorkflowEvaluator;
use App\Services\Git\ExerciseRepositoryFiles;

final class GitExercisePresenter
{
    public function __construct(
        private readonly ExerciseRepositoryFiles $files,
        private readonly AuthorWorkflowEvaluator $evaluator,
    ) {}

    /**
     * The Git box of the exercise page, or null when the exercise has nothing to do with the Git mode. "active" means
     * it takes the place of the editor; with the mode off again, only the last evaluation is left to see.
     *
     * @return array<string, mixed>|null
     */
    public function present(Exercise $exercise, TrainingSettings $settings): ?array
    {
        $active = $settings->git_enabled && ($exercise->git_branch !== null || $exercise->canMoveToGit());
        $submission = $exercise->authorSubmission;

        if (! $active && $submission === null) {
            return null;
        }

        return [
            'active' => $active,
            'provider' => $settings->git_provider ?? (string) config('git.provider'),
            'repository' => $settings->git_repository ?? (string) config('git.repository'),
            'branch' => $exercise->git_branch,
            'answerPath' => $this->files->answerPath($exercise),
            'codePath' => $this->files->codePath($exercise),
            'prepareUrl' => route('exercises.git.prepare', $exercise),
            'submitUrl' => route('exercises.git.submit', $exercise),
            'submission' => $submission === null ? null : $this->submission($submission),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function submission(AuthorSubmission $submission): array
    {
        $scores = $submission->scores();
        $commits = $submission->gitCommits();

        return [
            'status' => $submission->status->value,
            'error' => $submission->evaluation_error,
            'url' => $submission->pull_request_url,
            'title' => $submission->pull_request_title,
            'branch' => $submission->branch,
            'branchProblem' => $this->evaluator->branchProblem($submission->branch),
            'sizeProblem' => $this->evaluator->sizeProblem($commits),
            'commits' => array_map(fn (AuthorGitCommit $commit, array $saved): array => [
                'message' => strtok($commit->message, "\n") ?: '',
                'problem' => $this->evaluator->commitProblem($commit->message),
                'describesChange' => $saved['describes_change'] ?? null,
            ], $commits, $submission->commits),
            'scores' => $scores === null ? null : ['branch' => $scores->branch, 'commits' => $scores->commits, 'pullRequest' => $scores->pullRequest],
            'feedback' => $submission->feedback,
        ];
    }
}
