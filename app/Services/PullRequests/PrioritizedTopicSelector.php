<?php

declare(strict_types=1);

namespace App\Services\PullRequests;

use App\Contracts\TopicSelector;
use App\Data\PullRequestTopic;
use App\Enums\Level;
use App\Enums\Track;
use App\Models\PullRequest;
use App\Repositories\PullRequestRepository;
use App\UseCases\Progress\FindPreferredTopics;

/**
 * Picks a due review or a weak topic (feature 6) when one is still configured, in the requested domains and not
 * in the latest pull requests; otherwise falls back to the random selection with variety.
 */
final class PrioritizedTopicSelector implements TopicSelector
{
    /**
     * @param  array<string, array<string, list<string>>>  $topicsByTrack  config/domains.php
     */
    public function __construct(
        private readonly FindPreferredTopics $findPreferredTopics,
        private readonly RandomTopicSelector $randomTopicSelector,
        private readonly PullRequestRepository $repository,
        private readonly array $topicsByTrack,
        private readonly int $recentPullRequestsToAvoid,
    ) {}

    public function select(Track $track, Level $level, array $domains = []): PullRequestTopic
    {
        $recentTopics = $this->repository->latest($this->recentPullRequestsToAvoid)
            ->map(fn (PullRequest $recent): PullRequestTopic => $recent->pullRequestTopic())
            ->all();

        $candidates = array_values(array_filter(
            $this->findPreferredTopics->execute($track, $level),
            fn (PullRequestTopic $topic): bool => $this->isConfigured($track, $topic)
                && ($domains === [] || in_array($topic->domain, $domains, true))
                && ! $this->isAmong($topic, $recentTopics),
        ));

        if ($candidates === []) {
            return $this->randomTopicSelector->select($track, $level, $domains);
        }

        return $candidates[array_rand($candidates)];
    }

    private function isConfigured(Track $track, PullRequestTopic $topic): bool
    {
        return in_array($topic->topic, $this->topicsByTrack[$track->value][$topic->domain] ?? [], true);
    }

    /**
     * @param  array<int, PullRequestTopic>  $topics
     */
    private function isAmong(PullRequestTopic $topic, array $topics): bool
    {
        foreach ($topics as $listedTopic) {
            if ($topic->isSameAs($listedTopic)) {
                return true;
            }
        }

        return false;
    }
}
