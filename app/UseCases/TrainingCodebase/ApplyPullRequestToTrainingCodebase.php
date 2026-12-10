<?php

declare(strict_types=1);

namespace App\UseCases\TrainingCodebase;

use App\Data\PullRequestFile;
use App\Enums\PullRequestScope;
use App\Enums\ReviewAction;
use App\Infrastructure\TrainingCodebase\TrainingCodebaseFiles;
use App\Models\Review;
use App\Repositories\CodebaseChangeRepository;
use Illuminate\Support\Facades\Log;

/**
 * Spec 5.5: the project grows. A correct training codebase pull request that I approved becomes part of the project;
 * a pull request with problems never does.
 */
final class ApplyPullRequestToTrainingCodebase
{
    public function __construct(
        private readonly TrainingCodebaseFiles $files,
        private readonly CodebaseChangeRepository $changes,
    ) {}

    public function execute(Review $review): void
    {
        $pullRequest = $review->pullRequest;

        if ($pullRequest->scope !== PullRequestScope::TrainingCodebase
            || $pullRequest->has_issues
            || $review->action !== ReviewAction::ApproveAndMerge
            || $this->changes->wasApplied($pullRequest)) {
            return;
        }

        $files = $pullRequest->files();

        // Another pull request changed these files after this one was written: applying would undo it.
        if (! $this->startsFromTheCurrentProject($files)) {
            Log::warning("Pull request {$pullRequest->id} was not applied to the training codebase: the project changed after it was written.");

            return;
        }

        foreach ($files as $file) {
            $file->status === 'deleted' ? $this->files->delete($file->path) : $this->files->write($file->path, $file->after);
        }

        $this->changes->record($pullRequest, array_map(fn (PullRequestFile $file): string => $file->path, $files));
    }

    /**
     * @param  list<PullRequestFile>  $files
     */
    private function startsFromTheCurrentProject(array $files): bool
    {
        foreach ($files as $file) {
            $current = $this->files->read($file->path);
            $expected = $file->status === 'added' ? null : $file->before;

            if ($current !== $expected) {
                return false;
            }
        }

        return true;
    }
}
