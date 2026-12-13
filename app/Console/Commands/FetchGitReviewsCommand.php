<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Exceptions\GitHostingException;
use App\Repositories\PullRequestRepository;
use App\Repositories\TrainingSettingsRepository;
use App\UseCases\Git\FetchReviewFromGit;
use Illuminate\Console\Command;

final class FetchGitReviewsCommand extends Command
{
    protected $signature = 'git:fetch-reviews';

    protected $description = 'Read my reviews of the pull requests opened in the training repository';

    public function handle(TrainingSettingsRepository $settings, PullRequestRepository $pullRequests): int
    {
        if (! $settings->current()->git_enabled) {
            $this->error('The Git mode is off: turn it on in the settings page.');

            return self::FAILURE;
        }

        $waiting = $pullRequests->waitingForGitReview();

        if ($waiting->isEmpty()) {
            $this->line('No open pull request is waiting for a review.');

            return self::SUCCESS;
        }

        $failed = false;

        foreach ($waiting as $pullRequest) {
            try {
                // Resolved here, not injected: an incomplete configuration is a clear error, not a stack trace.
                $review = $this->laravel->make(FetchReviewFromGit::class)->execute($pullRequest);
                $this->line($review === null ? "PR {$pullRequest->id}: not reviewed yet." : "PR {$pullRequest->id}: review {$review->id} saved.");
            } catch (GitHostingException $exception) {
                $failed = true;
                $this->error("PR {$pullRequest->id}: {$exception->getMessage()}");
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
