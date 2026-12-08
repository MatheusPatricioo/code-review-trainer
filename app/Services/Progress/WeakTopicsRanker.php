<?php

declare(strict_types=1);

namespace App\Services\Progress;

use App\Data\TopicStanding;

/**
 * The weakest topics (spec, section 8.1): lowest average score among the topics with enough reviews;
 * on a tie, the topic with more mistakes comes first.
 */
final class WeakTopicsRanker
{
    /**
     * @param  list<TopicStanding>  $standings
     * @return list<TopicStanding>
     */
    public function rank(array $standings, int $minReviews, int $limit): array
    {
        $ranked = array_values(array_filter($standings, fn (TopicStanding $standing): bool => $standing->reviewCount() >= $minReviews));

        usort($ranked, fn (TopicStanding $first, TopicStanding $second): int => [$first->averageScore, $second->wrongCount]
            <=> [$second->averageScore, $first->wrongCount]);

        return array_slice($ranked, 0, $limit);
    }
}
