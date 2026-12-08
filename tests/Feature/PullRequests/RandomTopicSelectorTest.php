<?php

declare(strict_types=1);

namespace Tests\Feature\PullRequests;

use App\Data\PullRequestTopic;
use App\Enums\Level;
use App\Enums\Track;
use App\Repositories\PullRequestRepository;
use App\Services\PullRequests\RandomTopicSelector;
use App\Services\PullRequests\TopicPicker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class RandomTopicSelectorTest extends TestCase
{
    use RefreshDatabase;

    private PullRequestRepository $repository;

    private RandomTopicSelector $selector;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new PullRequestRepository;
        $this->selector = new RandomTopicSelector(
            $this->repository,
            new TopicPicker,
            topicsByTrack: ['main' => ['database' => ['indexes', 'transactions'], 'security' => ['XSS']]],
            recentPullRequestsToAvoid: 5,
        );
    }

    public function test_it_picks_a_topic_of_the_track(): void
    {
        $topic = $this->selector->select(Track::Main, Level::Dev1);

        $this->assertContains($topic->topic, ['indexes', 'transactions', 'XSS']);
    }

    public function test_it_avoids_the_topics_of_recent_pull_requests(): void
    {
        $this->generatedAbout('database', 'indexes');
        $this->generatedAbout('security', 'XSS');

        $this->assertEquals(new PullRequestTopic('database', 'transactions'), $this->selector->select(Track::Main, Level::Dev1));
    }

    public function test_it_only_picks_from_the_requested_domain(): void
    {
        $this->assertSame('security', $this->selector->select(Track::Main, Level::Dev1, domains: ['security'])->domain);
    }

    private function generatedAbout(string $domain, string $topic): void
    {
        $this->repository->create(PullRequestExamples::generated(topic: new PullRequestTopic($domain, $topic)), diff: '');
    }
}
