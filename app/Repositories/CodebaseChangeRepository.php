<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\CodebaseChange;
use App\Models\PullRequest;

final class CodebaseChangeRepository
{
    public function wasApplied(PullRequest $pullRequest): bool
    {
        return CodebaseChange::query()->where('pull_request_id', $pullRequest->id)->exists();
    }

    /**
     * @param  list<string>  $files
     */
    public function record(PullRequest $pullRequest, array $files): CodebaseChange
    {
        return CodebaseChange::query()->create(['pull_request_id' => $pullRequest->id, 'files' => $files, 'applied_at' => now()]);
    }

    public function forgetAll(): void
    {
        CodebaseChange::query()->delete();
    }
}
