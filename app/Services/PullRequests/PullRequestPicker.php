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
     * @param  list<string>  $weakAreaDomains  the domains of the radar area drawn for deliberate practice (feature 13)
     */
    public function pick(PullRequestCriteria $criteria, array $reviewedPullRequestIds, array $recentTopics, array $preferredTopics = [], array $weakAreaDomains = []): ?PullRequest
    {
        $candidates = $this->repository->readyCandidates($criteria, $reviewedPullRequestIds);

        $notRecent = $candidates->reject(fn (PullRequest $candidate): bool => $this->isIn($candidate->pullRequestTopic(), $recentTopics));
        $preferred = $notRecent->filter(fn (PullRequest $candidate): bool => $this->isIn($candidate->pullRequestTopic(), $preferredTopics));
        $ofWeakArea = $notRecent->filter(fn (PullRequest $candidate): bool => in_array($candidate->domain, $weakAreaDomains, true));

        return match (true) {
            $preferred->isNotEmpty() => $preferred->shuffle()->first(),
            $ofWeakArea->isNotEmpty() => $ofWeakArea->shuffle()->first(),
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
