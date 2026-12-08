<?php

declare(strict_types=1);

namespace App\UseCases\PullRequests;

use App\Data\PullRequestCriteria;
use App\Enums\Level;
use App\Enums\Track;
use App\Models\PullRequest;
use App\Repositories\ReviewRepository;
use App\Services\PullRequests\PullRequestPicker;

/**
 * Finds a validated pull request I have not reviewed yet, at my current level, preferring a topic I have not seen recently.
 */
final class FindPullRequestForTraining
{
    public function __construct(
        private readonly PullRequestPicker $picker,
        private readonly ReviewRepository $reviewRepository,
    ) {}

    public function execute(): ?PullRequest
    {
        return $this->picker->pick(
            $this->criteria(),
            $this->reviewRepository->reviewedPullRequestIds(),
            $this->reviewRepository->latestReviewedTopics((int) config('review.recent_pull_requests_to_avoid')),
        );
    }

    /**
     * The level comes from config until feature 5 (levels) keeps my current level.
     */
    public function criteria(): PullRequestCriteria
    {
        return new PullRequestCriteria(Track::Main, Level::from((string) config('review.default_level')));
    }
}
