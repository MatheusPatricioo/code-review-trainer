<?php

declare(strict_types=1);

namespace App\Services\Progress;

use App\Data\PullRequestTopic;
use App\Data\TopicPriorities;
use App\Data\TopicStanding;
use Carbon\CarbonImmutable;

/**
 * Splits the topics I trained into what to train first (spec, sections 5.3 and 8.5): reviews that are due,
 * oldest first (a mastered topic I failed is due right away), then the weakest topics.
 */
final class TopicPrioritizer
{
    public function __construct(private readonly WeakTopicsRanker $weakTopicsRanker) {}

    /**
     * @param  list<TopicStanding>  $standings
     */
    public function prioritize(array $standings, CarbonImmutable $now, int $minReviews, int $limit): TopicPriorities
    {
        $due = array_values(array_filter(
            $standings,
            fn (TopicStanding $standing): bool => $standing->nextReviewAt !== null && $standing->nextReviewAt->lessThanOrEqualTo($now),
        ));
        usort($due, fn (TopicStanding $first, TopicStanding $second): int => $first->nextReviewAt <=> $second->nextReviewAt);

        $notDue = array_values(array_filter($standings, fn (TopicStanding $standing): bool => ! in_array($standing, $due, true)));

        return new TopicPriorities(
            due: array_map($this->topicOf(...), $due),
            weak: array_map($this->topicOf(...), $this->weakTopicsRanker->rank($notDue, $minReviews, $limit)),
        );
    }

    private function topicOf(TopicStanding $standing): PullRequestTopic
    {
        return new PullRequestTopic($standing->domain, $standing->topic);
    }
}
