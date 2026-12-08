<?php

declare(strict_types=1);

namespace App\Services\PullRequests;

use App\Data\PullRequestTopic;
use Illuminate\Support\Arr;

/**
 * Picks the domain and topic of the next pull request in PHP, so the LLM cannot keep repeating its favorite problem.
 * First choice: a topic not used recently, in a domain other than the previous one. Then it relaxes those rules in that order.
 */
final class TopicPicker
{
    /**
     * @param  array<string, list<string>>  $topicsByDomain
     * @param  list<PullRequestTopic>  $recentTopics  Newest first.
     */
    public function pick(array $topicsByDomain, array $recentTopics): PullRequestTopic
    {
        $allTopics = [];

        foreach ($topicsByDomain as $domain => $topics) {
            foreach ($topics as $topic) {
                $allTopics[] = new PullRequestTopic($domain, $topic);
            }
        }

        $previousDomain = $recentTopics[0]->domain ?? null;
        $notRecent = array_values(array_filter(
            $allTopics,
            fn (PullRequestTopic $candidate): bool => ! $this->isRecent($candidate, $recentTopics),
        ));
        $notRecentInAnotherDomain = array_values(array_filter(
            $notRecent,
            fn (PullRequestTopic $candidate): bool => $candidate->domain !== $previousDomain,
        ));

        $candidates = match (true) {
            $notRecentInAnotherDomain !== [] => $notRecentInAnotherDomain,
            $notRecent !== [] => $notRecent,
            default => $allTopics,
        };

        return $this->pickEvenlyAcrossDomains($candidates);
    }

    /**
     * @param  list<PullRequestTopic>  $recentTopics
     */
    private function isRecent(PullRequestTopic $candidate, array $recentTopics): bool
    {
        foreach ($recentTopics as $recentTopic) {
            if ($candidate->isSameAs($recentTopic)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Picks the domain first, so a domain with many topics does not show up more often.
     *
     * @param  list<PullRequestTopic>  $candidates
     */
    private function pickEvenlyAcrossDomains(array $candidates): PullRequestTopic
    {
        $candidatesByDomain = [];

        foreach ($candidates as $candidate) {
            $candidatesByDomain[$candidate->domain][] = $candidate;
        }

        return Arr::random(Arr::random($candidatesByDomain));
    }
}
