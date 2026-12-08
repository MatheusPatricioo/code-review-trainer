<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Data\GeneratedPullRequest;
use App\Models\PullRequest;
use Illuminate\Database\Eloquent\Collection;

final class PullRequestRepository
{
    public function create(GeneratedPullRequest $pullRequest, string $generatedBy, string $validatedBy): PullRequest
    {
        return PullRequest::query()->create([
            'domain' => $pullRequest->topic->domain,
            'topic' => $pullRequest->topic->topic,
            'title' => $pullRequest->title,
            'description' => $pullRequest->description,
            'file_path' => $pullRequest->filePath,
            'code' => $pullRequest->code,
            'has_issues' => $pullRequest->answerKey->hasIssues(),
            'answer_key' => $pullRequest->answerKey->toArray(),
            'generated_by' => $generatedBy,
            'validated_by' => $validatedBy,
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
