<?php

declare(strict_types=1);

namespace Tests\Unit\Services\PullRequests;

use App\Data\PullRequestTopic;
use App\Services\PullRequests\TopicPicker;
use PHPUnit\Framework\TestCase;

class TopicPickerTest extends TestCase
{
    private TopicPicker $topicPicker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->topicPicker = new TopicPicker;
    }

    public function test_it_does_not_pick_a_recent_topic(): void
    {
        $topic = $this->topicPicker->pick(
            ['database' => ['N+1 queries', 'indexes']],
            recentTopics: [new PullRequestTopic('database', 'N+1 queries')],
        );

        $this->assertEquals(new PullRequestTopic('database', 'indexes'), $topic);
    }

    public function test_it_does_not_pick_the_domain_of_the_previous_pull_request(): void
    {
        $topic = $this->topicPicker->pick(
            ['database' => ['indexes'], 'security' => ['XSS']],
            recentTopics: [new PullRequestTopic('database', 'transactions')],
        );

        $this->assertEquals(new PullRequestTopic('security', 'XSS'), $topic);
    }

    public function test_avoiding_recent_topics_matters_more_than_changing_the_domain(): void
    {
        $topic = $this->topicPicker->pick(
            ['database' => ['indexes'], 'security' => ['XSS']],
            recentTopics: [new PullRequestTopic('database', 'transactions'), new PullRequestTopic('security', 'XSS')],
        );

        $this->assertEquals(new PullRequestTopic('database', 'indexes'), $topic);
    }

    public function test_it_still_picks_a_topic_when_every_topic_is_recent(): void
    {
        $topic = $this->topicPicker->pick(
            ['database' => ['indexes']],
            recentTopics: [new PullRequestTopic('database', 'indexes')],
        );

        $this->assertEquals(new PullRequestTopic('database', 'indexes'), $topic);
    }

    public function test_it_picks_any_topic_when_there_is_no_history(): void
    {
        $topic = $this->topicPicker->pick(['database' => ['indexes', 'transactions']], recentTopics: []);

        $this->assertContains($topic->topic, ['indexes', 'transactions']);
    }
}
