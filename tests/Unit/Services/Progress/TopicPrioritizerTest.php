<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Progress;

use App\Data\PullRequestTopic;
use App\Data\TopicStanding;
use App\Services\Progress\TopicPrioritizer;
use App\Services\Progress\WeakTopicsRanker;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class TopicPrioritizerTest extends TestCase
{
    private TopicPrioritizer $prioritizer;

    private CarbonImmutable $now;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prioritizer = new TopicPrioritizer(new WeakTopicsRanker);
        $this->now = CarbonImmutable::parse('2026-12-08 10:00:00');
    }

    public function test_there_is_no_priority_without_progress(): void
    {
        $priorities = $this->prioritizer->prioritize([], $this->now, minReviews: 2, limit: 5);

        $this->assertSame([[], []], [$priorities->due, $priorities->weak]);
    }

    public function test_the_due_reviews_come_oldest_first(): void
    {
        $priorities = $this->prioritizer->prioritize([
            $this->standing('caching', nextReviewAt: '2026-12-07 10:00:00'),
            $this->standing('indexes', nextReviewAt: '2026-12-01 10:00:00'),
        ], $this->now, minReviews: 2, limit: 5);

        $this->assertEquals([new PullRequestTopic('database', 'indexes'), new PullRequestTopic('database', 'caching')], $priorities->due);
    }

    public function test_a_review_scheduled_for_later_is_not_due(): void
    {
        $priorities = $this->prioritizer->prioritize([$this->standing('caching', nextReviewAt: '2026-12-09 10:00:00')], $this->now, minReviews: 2, limit: 5);

        $this->assertSame([], $priorities->due);
    }

    public function test_the_weak_topics_come_weakest_first(): void
    {
        $priorities = $this->prioritizer->prioritize([
            $this->standing('caching', averageScore: 6.0),
            $this->standing('indexes', averageScore: 3.0),
        ], $this->now, minReviews: 2, limit: 5);

        $this->assertEquals([new PullRequestTopic('database', 'indexes'), new PullRequestTopic('database', 'caching')], $priorities->weak);
    }

    public function test_a_due_topic_is_not_repeated_among_the_weak_topics(): void
    {
        $priorities = $this->prioritizer->prioritize([
            $this->standing('caching', averageScore: 3.0, nextReviewAt: '2026-12-07 10:00:00'),
            $this->standing('indexes', averageScore: 5.0),
        ], $this->now, minReviews: 2, limit: 5);

        $this->assertEquals([new PullRequestTopic('database', 'indexes')], $priorities->weak);
    }

    private function standing(string $topic, float $averageScore = 5.0, ?string $nextReviewAt = null): TopicStanding
    {
        return new TopicStanding(
            'database',
            $topic,
            correctCount: 1,
            wrongCount: 1,
            averageScore: $averageScore,
            nextReviewAt: $nextReviewAt === null ? null : CarbonImmutable::parse($nextReviewAt),
        );
    }
}
