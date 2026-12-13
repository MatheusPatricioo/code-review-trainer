<?php

declare(strict_types=1);

namespace App\Models;

use App\Data\AuthorGitCommit;
use App\Data\AuthorWorkflowScores;
use App\Enums\ExerciseAnswerStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The pull request I opened as the author of an exercise fix (spec 3.2.1), as it was the last time I sent it.
 *
 * @property int $id
 * @property int $exercise_id
 * @property string $branch
 * @property list<array{message: string, changed_lines: int, changed_files: int, describes_change?: bool}> $commits
 * @property string $pull_request_url
 * @property string $pull_request_title
 * @property string $pull_request_description
 * @property ExerciseAnswerStatus $status
 * @property float|null $branch_score
 * @property float|null $commits_score
 * @property float|null $pull_request_score
 * @property string|null $feedback
 * @property string|null $evaluated_by
 * @property string|null $evaluation_error
 * @property int $attempts
 * @property-read Exercise $exercise
 */
#[Fillable([
    'exercise_id', 'branch', 'commits', 'pull_request_url', 'pull_request_title', 'pull_request_description', 'status',
    'branch_score', 'commits_score', 'pull_request_score', 'feedback', 'evaluated_by', 'evaluation_error', 'attempts',
])]
class AuthorSubmission extends Model
{
    protected function casts(): array
    {
        return [
            'commits' => 'array',
            'status' => ExerciseAnswerStatus::class,
            'branch_score' => 'float',
            'commits_score' => 'float',
            'pull_request_score' => 'float',
            'attempts' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Exercise, $this>
     */
    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }

    /**
     * @return list<AuthorGitCommit>
     */
    public function gitCommits(): array
    {
        return array_map(fn (array $commit): AuthorGitCommit => new AuthorGitCommit($commit['message'], $commit['changed_lines'], $commit['changed_files']), $this->commits);
    }

    /**
     * Null until the evaluation ends.
     */
    public function scores(): ?AuthorWorkflowScores
    {
        return $this->status === ExerciseAnswerStatus::Evaluated
            ? new AuthorWorkflowScores((float) $this->branch_score, (float) $this->commits_score, (float) $this->pull_request_score)
            : null;
    }
}
