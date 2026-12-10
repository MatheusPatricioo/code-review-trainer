<?php

declare(strict_types=1);

namespace App\UseCases\Progress;

use App\Data\PullRequestTopic;
use App\Data\TopicPriorities;
use App\Enums\Level;
use App\Enums\Track;
use App\Repositories\TopicProgressRepository;
use App\Services\Progress\TopicPrioritizer;

/**
 * The topics the next pull request should be about (spec, sections 5.3 and 8.5): due reviews always come first;
 * otherwise, the weak topics, only part of the time, so the training keeps its variety.
 */
final class FindPreferredTopics
{
    public function __construct(
        private readonly TopicProgressRepository $repository,
        private readonly TopicPrioritizer $prioritizer,
    ) {}

    /**
     * @return list<PullRequestTopic>
     */
    public function execute(Track $track, Level $level): array
    {
        $priorities = $this->priorities($track, $level);

        if ($priorities->due !== []) {
            return $priorities->due;
        }

        return $this->weakTopicChanceHits() ? $priorities->weak : [];
    }

    public function hasDueReview(Track $track, Level $level): bool
    {
        return $this->priorities($track, $level)->due !== [];
    }

    private function priorities(Track $track, Level $level): TopicPriorities
    {
        return $this->prioritizer->prioritize(
            $this->repository->standings($track, $level),
            now()->toImmutable(),
            (int) config('progress.weak_topics.min_reviews'),
            (int) config('progress.weak_topics.limit'),
        );
    }

    private function weakTopicChanceHits(): bool
    {
        return random_int(1, 100) <= (int) round((float) config('progress.weak_topic_chance') * 100);
    }
}
