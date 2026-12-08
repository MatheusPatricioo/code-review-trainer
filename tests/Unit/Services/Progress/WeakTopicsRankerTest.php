<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Progress;

use App\Data\TopicStanding;
use App\Services\Progress\WeakTopicsRanker;
use Tests\TestCase;

class WeakTopicsRankerTest extends TestCase
{
    private WeakTopicsRanker $ranker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ranker = new WeakTopicsRanker;
    }

    public function test_there_is_no_weak_topic_without_progress(): void
    {
        $this->assertSame([], $this->ranker->rank([], minReviews: 2, limit: 5));
    }

    public function test_the_weakest_topics_come_first(): void
    {
        $weak = $this->ranker->rank([
            $this->standing('caching', averageScore: 8.0),
            $this->standing('n+1 queries', averageScore: 4.0),
            $this->standing('transactions', averageScore: 6.0),
        ], minReviews: 2, limit: 5);

        $this->assertSame(['n+1 queries', 'transactions', 'caching'], $this->topics($weak));
    }

    public function test_a_topic_with_fewer_reviews_than_the_minimum_is_not_ranked(): void
    {
        $weak = $this->ranker->rank([
            $this->standing('caching', averageScore: 2.0, correct: 0, wrong: 1),
            $this->standing('transactions', averageScore: 6.0),
        ], minReviews: 2, limit: 5);

        $this->assertSame(['transactions'], $this->topics($weak));
    }

    public function test_a_tie_on_the_average_puts_the_topic_with_more_mistakes_first(): void
    {
        $weak = $this->ranker->rank([
            $this->standing('caching', averageScore: 5.0, correct: 2, wrong: 1),
            $this->standing('transactions', averageScore: 5.0, correct: 1, wrong: 3),
        ], minReviews: 2, limit: 5);

        $this->assertSame(['transactions', 'caching'], $this->topics($weak));
    }

    public function test_only_the_limit_of_topics_is_returned(): void
    {
        $weak = $this->ranker->rank([
            $this->standing('caching', averageScore: 8.0),
            $this->standing('n+1 queries', averageScore: 4.0),
            $this->standing('transactions', averageScore: 6.0),
        ], minReviews: 2, limit: 2);

        $this->assertSame(['n+1 queries', 'transactions'], $this->topics($weak));
    }

    private function standing(string $topic, float $averageScore, int $correct = 1, int $wrong = 1): TopicStanding
    {
        return new TopicStanding('database', $topic, $correct, $wrong, $averageScore);
    }

    /**
     * @param  list<TopicStanding>  $standings
     * @return list<string>
     */
    private function topics(array $standings): array
    {
        return array_map(fn (TopicStanding $standing): string => $standing->topic, $standings);
    }
}
