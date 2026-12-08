<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Data\GeneratedPullRequest;
use App\Data\PullRequestFile;
use App\Enums\PullRequestStatus;
use App\Models\PullRequest;
use Illuminate\Database\Eloquent\Collection;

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
     * @return Collection<int, PullRequest>
     */
    public function latestWithReviews(int $limit): Collection
    {
        return PullRequest::query()->with('review')->latest('id')->limit($limit)->get();
    }

    /**
     * @return Collection<int, PullRequest>
     */
    public function latest(int $limit): Collection
    {
        return PullRequest::query()->latest('id')->limit($limit)->get();
    }
}
