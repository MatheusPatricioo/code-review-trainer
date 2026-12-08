<?php

declare(strict_types=1);

namespace Tests\Feature\PullRequests;

use App\Data\PullRequestTopic;
use App\Enums\Level;
use App\Enums\Track;
use App\Models\TopicProgress;
use App\Repositories\PullRequestRepository;
use App\Services\PullRequests\PrioritizedTopicSelector;
use App\Services\PullRequests\RandomTopicSelector;
use App\Services\PullRequests\TopicPicker;
use App\UseCases\Progress\FindPreferredTopics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class PrioritizedTopicSelectorTest extends TestCase
{
    use RefreshDatabase;

    private PullRequestRepository $repository;

    private PrioritizedTopicSelector $selector;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-08 10:00:00');
        config(['progress.weak_topic_chance' => 1.0, 'progress.weak_topics' => ['min_reviews' => 2, 'limit' => 5]]);

        $topicsByTrack = ['main' => ['database' => ['indexes', 'transactions', 'caching'], 'security' => ['XSS']]];
        $this->repository = new PullRequestRepository;
        $this->selector = new PrioritizedTopicSelector(
            $this->app->make(FindPreferredTopics::class),
            new RandomTopicSelector($this->repository, new TopicPicker, $topicsByTrack, recentPullRequestsToAvoid: 5),
            $this->repository,
            $topicsByTrack,
            recentPullRequestsToAvoid: 5,
        );
    }

    public function test_it_picks_a_topic_with_a_due_review(): void
    {
        $this->progress('database', 'caching', averageScore: 9.0, nextReviewAt: '2026-12-07 10:00:00');

        $this->assertEquals(new PullRequestTopic('database', 'caching'), $this->selector->select(Track::Main, Level::Dev1));
    }

    public function test_it_picks_a_weak_topic(): void
    {
        $this->progress('database', 'transactions', averageScore: 3.0);

        $this->assertEquals(new PullRequestTopic('database', 'transactions'), $this->selector->select(Track::Main, Level::Dev1));
    }

    public function test_without_priorities_it_picks_any_topic_of_the_track(): void
    {
        $topic = $this->selector->select(Track::Main, Level::Dev1);

        $this->assertContains($topic->topic, ['indexes', 'transactions', 'caching', 'XSS']);
    }

    public function test_it_skips_a_preferred_topic_of_another_domain_when_a_domain_is_requested(): void
    {
        $this->progress('database', 'transactions', averageScore: 3.0);

        $this->assertEquals(new PullRequestTopic('security', 'XSS'), $this->selector->select(Track::Main, Level::Dev1, domains: ['security']));
    }

    public function test_it_skips_a_preferred_topic_that_is_no_longer_configured(): void
    {
        $this->progress('database', 'sharding', averageScore: 3.0);

        $this->assertNotSame('sharding', $this->selector->select(Track::Main, Level::Dev1)->topic);
    }

    public function test_it_skips_a_preferred_topic_of_a_recent_pull_request(): void
    {
        $this->progress('database', 'transactions', averageScore: 3.0);
        $this->repository->create(PullRequestExamples::generated(topic: new PullRequestTopic('database', 'transactions')), diff: '');

        $this->assertNotSame('transactions', $this->selector->select(Track::Main, Level::Dev1)->topic);
    }

    private function progress(string $domain, string $topic, float $averageScore, ?string $nextReviewAt = null): void
    {
        TopicProgress::query()->create([
            'track' => 'main',
            'level' => 'dev_1',
            'domain' => $domain,
            'topic' => $topic,
            'correct_count' => 1,
            'wrong_count' => 1,
            'average_score' => $averageScore,
            'next_review_at' => $nextReviewAt,
        ]);
    }
}
