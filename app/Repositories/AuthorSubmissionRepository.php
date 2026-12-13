<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Data\AuthorGitCommit;
use App\Data\AuthorGitPullRequest;
use App\Data\AuthorPullRequestJudgement;
use App\Data\AuthorWorkflowAverages;
use App\Data\AuthorWorkflowScores;
use App\Data\DashboardFilter;
use App\Enums\ExerciseAnswerStatus;
use App\Models\AuthorSubmission;
use App\Models\Exercise;
use Carbon\CarbonImmutable;

final class AuthorSubmissionRepository
{
    /**
     * The pull request as it is now, waiting for its evaluation; it replaces what I sent before.
     *
     * @param  list<AuthorGitCommit>  $commits
     */
    public function record(Exercise $exercise, AuthorGitPullRequest $pullRequest, array $commits): AuthorSubmission
    {
        $submission = AuthorSubmission::query()->firstOrNew(['exercise_id' => $exercise->id]);
        $submission->fill([
            'branch' => $pullRequest->headBranch,
            'commits' => array_map(fn (AuthorGitCommit $commit): array => [
                'message' => mb_scrub($commit->message, 'UTF-8'), 'changed_lines' => $commit->changedLines, 'changed_files' => $commit->changedFiles,
            ], $commits),
            'pull_request_url' => $pullRequest->url,
            'pull_request_title' => mb_scrub($pullRequest->title, 'UTF-8'),
            'pull_request_description' => mb_scrub($pullRequest->description, 'UTF-8'),
            'status' => ExerciseAnswerStatus::Evaluating,
            'branch_score' => null,
            'commits_score' => null,
            'pull_request_score' => null,
            'feedback' => null,
            'evaluated_by' => null,
            'evaluation_error' => null,
            'attempts' => (int) $submission->attempts + 1,
        ])->save();

        return $submission;
    }

    public function markEvaluated(AuthorSubmission $submission, AuthorWorkflowScores $scores, AuthorPullRequestJudgement $judgement, string $evaluatedBy): void
    {
        $submission->update([
            'status' => ExerciseAnswerStatus::Evaluated,
            'commits' => array_map(
                fn (array $commit, bool $describes): array => [...$commit, 'describes_change' => $describes],
                $submission->commits,
                $judgement->commitsDescribeChange,
            ),
            'branch_score' => $scores->branch,
            'commits_score' => $scores->commits,
            'pull_request_score' => $scores->pullRequest,
            'feedback' => $judgement->feedback,
            'evaluated_by' => $evaluatedBy,
            'evaluation_error' => null,
        ]);
    }

    public function markEvaluationFailed(AuthorSubmission $submission, string $reason): void
    {
        $submission->update(['status' => ExerciseAnswerStatus::EvaluationFailed, 'evaluation_error' => $reason]);
    }

    /**
     * My averages as the author with the filters of the dashboard, or null without any evaluated pull request.
     */
    public function averages(DashboardFilter $filter, ?CarbonImmutable $since): ?AuthorWorkflowAverages
    {
        $submissions = AuthorSubmission::query()
            ->where('status', ExerciseAnswerStatus::Evaluated)
            ->when($since !== null, fn ($query) => $query->where('updated_at', '>=', $since))
            ->whereHas('exercise.lesson', fn ($lessons) => $lessons->where('track', $filter->track->value)
                ->when($filter->level !== null, fn ($query) => $query->where('level', $filter->level->value))
                ->when($filter->domain !== null, fn ($query) => $query->where('domain', $filter->domain)))
            ->get();

        if ($submissions->isEmpty()) {
            return null;
        }

        return new AuthorWorkflowAverages($submissions->count(), new AuthorWorkflowScores(
            round((float) $submissions->avg('branch_score'), 1),
            round((float) $submissions->avg('commits_score'), 1),
            round((float) $submissions->avg('pull_request_score'), 1),
        ));
    }
}
