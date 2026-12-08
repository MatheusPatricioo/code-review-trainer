<?php

declare(strict_types=1);

namespace App\UseCases\PullRequests;

use App\Data\PullRequestCriteria;
use App\Enums\Level;
use App\Enums\Track;
use App\Models\PullRequest;
use App\Repositories\ReviewRepository;
use App\Services\PullRequests\PullRequestPicker;
use App\UseCases\Progress\FindPreferredTopics;

/**
 * Finds a validated pull request I have not reviewed yet, at my current level, preferring a topic I have not seen recently
 * and a due review or weak topic (feature 6).
 */
final class FindPullRequestForTraining
{
    public function __construct(
        private readonly PullRequestPicker $picker,
        private readonly ReviewRepository $reviewRepository,
        private readonly FindPreferredTopics $findPreferredTopics,
    ) {}

    public function execute(): ?PullRequest
    {
        $criteria = $this->criteria();

        return $this->picker->pick(
            $criteria,
            $this->reviewRepository->reviewedPullRequestIds(),
            $this->reviewRepository->latestReviewedTopics((int) config('review.recent_pull_requests_to_avoid')),
            $this->findPreferredTopics->execute($criteria->track, $criteria->level),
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
