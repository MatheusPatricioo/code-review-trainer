<?php

declare(strict_types=1);

namespace App\UseCases\Git;

use App\Contracts\GitHostingClient;
use App\Data\GitPullRequestPublication;
use App\Exceptions\GitHostingException;
use App\Models\PullRequest;
use App\Repositories\TrainingSettingsRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Spec 3.2: opens the pull request in the training repository, so I review it on GitHub or GitLab. Only the code,
 * the title and the description go: never the answer key.
 */
final class PublishPullRequestToGit
{
    public function __construct(
        private readonly GitHostingClient $git,
        private readonly TrainingSettingsRepository $settings,
    ) {}

    /**
     * @throws GitHostingException
     */
    public function execute(PullRequest $pullRequest): void
    {
        if ($pullRequest->git_number !== null) {
            return;
        }

        $baseFiles = [];
        $headFiles = [];

        foreach ($pullRequest->files() as $file) {
            $baseFiles[$file->path] = $file->status === 'added' ? null : $file->before;
            $headFiles[$file->path] = $file->status === 'deleted' ? null : $file->after;
        }

        $published = $this->git->publishPullRequest(new GitPullRequestPublication(
            'review/'.$pullRequest->id.'-'.Str::limit(Str::slug($pullRequest->title), 40, ''),
            $pullRequest->title,
            $pullRequest->description,
            $baseFiles,
            $headFiles,
        ));

        $pullRequest->update([
            'git_provider' => $this->settings->current()->git_provider ?? (string) config('git.provider'),
            'git_number' => $published->number,
            'git_url' => $published->url,
            'git_published_at' => Carbon::now(),
        ]);
    }
}
