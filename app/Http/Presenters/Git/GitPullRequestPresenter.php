<?php

declare(strict_types=1);

namespace App\Http\Presenters\Git;

use App\Models\PullRequest;
use App\Models\TrainingSettings;

final class GitPullRequestPresenter
{
    /**
     * The Git box of the pull request page, or null when the Git mode is off.
     *
     * @return array<string, mixed>|null
     */
    public function present(PullRequest $pullRequest, TrainingSettings $settings): ?array
    {
        if (! $settings->git_enabled) {
            return null;
        }

        return [
            'provider' => $pullRequest->git_provider ?? $settings->git_provider ?? (string) config('git.provider'),
            'url' => $pullRequest->git_url,
            'publishUrl' => route('pull-requests.git.publish', $pullRequest),
            'fetchReviewUrl' => route('pull-requests.git.review', $pullRequest),
        ];
    }
}
