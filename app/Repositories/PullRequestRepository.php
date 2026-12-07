<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Data\GeneratedPullRequest;
use App\Models\PullRequest;

final class PullRequestRepository
{
    public function create(GeneratedPullRequest $pullRequest, string $generatedBy, string $validatedBy): PullRequest
    {
        return PullRequest::query()->create([
            'domain' => $pullRequest->domain,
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
}
