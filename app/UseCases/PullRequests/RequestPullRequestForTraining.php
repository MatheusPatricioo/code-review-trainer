<?php

declare(strict_types=1);

namespace App\UseCases\PullRequests;

use App\Contracts\TopicSelector;
use App\Data\PullRequestTarget;
use App\Jobs\GeneratePullRequestJob;
use App\Models\PullRequest;

/**
 * "Next pull request": reuses a ready one when there is one; otherwise asks the queue to generate one
 * (generated, validated and generated again if rejected) and returns null, so the caller waits.
 */
final class RequestPullRequestForTraining
{
    public function __construct(
        private readonly FindPullRequestForTraining $findPullRequest,
        private readonly TopicSelector $topicSelector,
    ) {}

    public function execute(): ?PullRequest
    {
        $ready = $this->findPullRequest->execute();

        if ($ready !== null) {
            return $ready;
        }

        $criteria = $this->findPullRequest->criteria();

        GeneratePullRequestJob::dispatch(new PullRequestTarget(
            $criteria->track,
            $criteria->level,
            $this->topicSelector->select($criteria->track, $criteria->level),
            random_int(...config('review.difficulty_range')),
        ));

        return null;
    }
}
