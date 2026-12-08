<?php

declare(strict_types=1);

namespace App\Services\PullRequests;

use App\Data\PullRequestCriteria;
use App\Data\PullRequestTopic;
use App\Models\PullRequest;
use App\Repositories\PullRequestRepository;

/**
 * Before generating, reuses a validated pull request I have not reviewed yet (spec, section 9.1),
 * preferring a topic I have not seen recently and, among those, a preferred topic (due review or weak point).
 */
final class PullRequestPicker
{
    public function __construct(private readonly PullRequestRepository $repository) {}

    /**
     * @param  list<int>  $reviewedPullRequestIds
     * @param  list<PullRequestTopic>  $recentTopics
     * @param  list<PullRequestTopic>  $preferredTopics
     */
    public function pick(PullRequestCriteria $criteria, array $reviewedPullRequestIds, array $recentTopics, array $preferredTopics = []): ?PullRequest
    {
        $candidates = $this->repository->readyCandidates($criteria, $reviewedPullRequestIds);

        $notRecent = $candidates->reject(fn (PullRequest $candidate): bool => $this->isIn($candidate->pullRequestTopic(), $recentTopics));
        $preferred = $notRecent->filter(fn (PullRequest $candidate): bool => $this->isIn($candidate->pullRequestTopic(), $preferredTopics));

        return match (true) {
            $preferred->isNotEmpty() => $preferred->shuffle()->first(),
            $notRecent->isNotEmpty() => $notRecent->shuffle()->first(),
            default => $candidates->shuffle()->first(),
        };
    }

    /**
     * @param  list<PullRequestTopic>  $topics
     */
    private function isIn(PullRequestTopic $topic, array $topics): bool
    {
        foreach ($topics as $listedTopic) {
            if ($topic->isSameAs($listedTopic)) {
                return true;
            }
        }

        return false;
    }
}
