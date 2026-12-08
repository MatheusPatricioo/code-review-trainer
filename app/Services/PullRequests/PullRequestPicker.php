<?php

declare(strict_types=1);

namespace App\Services\PullRequests;

use App\Data\PullRequestCriteria;
use App\Data\PullRequestTopic;
use App\Models\PullRequest;
use App\Repositories\PullRequestRepository;

/**
 * Before generating, reuses a validated pull request I have not reviewed yet (spec, section 9.1),
 * preferring a topic I have not seen recently.
 */
final class PullRequestPicker
{
    public function __construct(private readonly PullRequestRepository $repository) {}

    /**
     * @param  list<int>  $reviewedPullRequestIds
     * @param  list<PullRequestTopic>  $recentTopics
     */
    public function pick(PullRequestCriteria $criteria, array $reviewedPullRequestIds, array $recentTopics): ?PullRequest
    {
        $candidates = $this->repository->readyCandidates($criteria, $reviewedPullRequestIds);

        $notRecent = $candidates->reject(fn (PullRequest $candidate): bool => $this->isRecent($candidate->pullRequestTopic(), $recentTopics));

        return ($notRecent->isNotEmpty() ? $notRecent : $candidates)->shuffle()->first();
    }

    /**
     * @param  list<PullRequestTopic>  $recentTopics
     */
    private function isRecent(PullRequestTopic $topic, array $recentTopics): bool
    {
        foreach ($recentTopics as $recentTopic) {
            if ($topic->isSameAs($recentTopic)) {
                return true;
            }
        }

        return false;
    }
}
