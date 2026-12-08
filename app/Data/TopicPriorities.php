<?php

declare(strict_types=1);

namespace App\Data;

/**
 * The topics to train first: reviews that are due (oldest first) and the weakest topics.
 */
final readonly class TopicPriorities
{
    /**
     * @param  list<PullRequestTopic>  $due
     * @param  list<PullRequestTopic>  $weak
     */
    public function __construct(
        public array $due,
        public array $weak,
    ) {}
}
