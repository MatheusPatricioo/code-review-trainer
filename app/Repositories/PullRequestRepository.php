<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Data\GeneratedPullRequest;
use App\Data\PullRequestCriteria;
use App\Data\PullRequestFile;
use App\Enums\PullRequestStatus;
use App\Models\PullRequest;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

final class PullRequestRepository
{
    /**
     * Saves a freshly generated pull request; it waits for the independent validator.
     */
    public function create(GeneratedPullRequest $pullRequest, string $diff): PullRequest
    {
        return PullRequest::query()->create([
            'track' => $pullRequest->track,
            'level' => $pullRequest->level,
            'domain' => $pullRequest->topic->domain,
            'topic' => $pullRequest->topic->topic,
            'difficulty' => $pullRequest->difficulty,
            'title' => $pullRequest->title,
            'description' => $pullRequest->description,
            'files' => array_map(fn (PullRequestFile $file): array => $file->toArray(), $pullRequest->files),
            'diff' => $diff,
            'has_issues' => $pullRequest->answerKey->hasIssues(),
            'answer_key' => $pullRequest->answerKey->toArray(),
            'status' => PullRequestStatus::Validating,
            'generated_by' => $pullRequest->generatedBy,
            'scope' => $pullRequest->scope,
            'modules' => $pullRequest->modules,
            'origin' => $pullRequest->origin,
            'real_bug_source_id' => $pullRequest->realBugSourceId,
        ]);
    }

    public function markReady(PullRequest $pullRequest, string $validatedBy): void
    {
        $pullRequest->update([
            'status' => PullRequestStatus::Ready,
            'validated_by' => $validatedBy,
            'validated_at' => now(),
            'rejection_reason' => null,
        ]);
    }

    public function markRejected(PullRequest $pullRequest, string $validatedBy, string $reason): void
    {
        $pullRequest->update([
            'status' => PullRequestStatus::Rejected,
            'validated_by' => $validatedBy,
            'rejection_reason' => $reason,
        ]);
    }

    /**
     * Validated pull requests matching the criteria, except the given ones.
     *
     * @param  list<int>  $exceptIds
     * @return Collection<int, PullRequest>
     */
    public function readyCandidates(PullRequestCriteria $criteria, array $exceptIds): Collection
    {
        return PullRequest::query()
            ->where('status', PullRequestStatus::Ready)
            ->where('track', $criteria->track)
            ->where('level', $criteria->level)
            ->when($criteria->domain !== null, fn ($query) => $query->where('domain', $criteria->domain))
            ->when($criteria->topic !== null, fn ($query) => $query->where('topic', $criteria->topic))
            ->when($criteria->difficulty !== null, fn ($query) => $query->where('difficulty', $criteria->difficulty))
            ->when($criteria->domains !== [], fn ($query) => $query->whereIn('domain', $criteria->domains))
            ->whereNotIn('id', $exceptIds)
            ->get();
    }

    /**
     * @return Collection<int, PullRequest>
     */
    public function latestWithReviews(int $limit): Collection
    {
        return PullRequest::query()->where('status', PullRequestStatus::Ready)->with('review')->latest('id')->limit($limit)->get();
    }

    /**
     * @return Collection<int, PullRequest>
     */
    public function latest(int $limit): Collection
    {
        return PullRequest::query()->latest('id')->limit($limit)->get();
    }

    /**
     * Opened in the training repository (Git mode) and not reviewed yet, oldest first.
     *
     * @return Collection<int, PullRequest>
     */
    public function waitingForGitReview(): Collection
    {
        return PullRequest::query()->where('status', PullRequestStatus::Ready)->whereNotNull('git_number')->whereDoesntHave('review')->oldest('id')->get();
    }

    /**
     * Rejected before the cutoff and never reviewed.
     */
    public function deleteRejectedBefore(Carbon $cutoff): int
    {
        return PullRequest::query()->where('status', PullRequestStatus::Rejected)->where('updated_at', '<', $cutoff)->whereDoesntHave('review')->delete();
    }
}
