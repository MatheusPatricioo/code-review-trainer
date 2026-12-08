<?php

declare(strict_types=1);

namespace App\Services\PullRequests;

use App\Contracts\TopicSelector;
use App\Data\PullRequestTopic;
use App\Enums\Level;
use App\Enums\Track;
use App\Models\PullRequest;
use App\Repositories\PullRequestRepository;

/**
 * Picks a topic at random, avoiding the topics of the latest pull requests (and the previous domain when possible).
 * The level does not change the topics; it is the fallback of PrioritizedTopicSelector.
 */
final class RandomTopicSelector implements TopicSelector
{
    /**
     * @param  array<string, array<string, list<string>>>  $topicsByTrack  config/domains.php
     */
    public function __construct(
        private readonly PullRequestRepository $repository,
        private readonly TopicPicker $topicPicker,
        private readonly array $topicsByTrack,
        private readonly int $recentPullRequestsToAvoid,
    ) {}

    public function select(Track $track, Level $level, ?string $domain = null): PullRequestTopic
    {
        $topicsByDomain = $this->topicsByTrack[$track->value] ?? [];

        if ($domain !== null) {
            $topicsByDomain = array_intersect_key($topicsByDomain, [$domain => true]);
        }

        $recentTopics = $this->repository->latest($this->recentPullRequestsToAvoid)
            ->map(fn (PullRequest $recent): PullRequestTopic => $recent->pullRequestTopic())
            ->values()
            ->all();

        return $this->topicPicker->pick($topicsByDomain, $recentTopics);
    }
}
