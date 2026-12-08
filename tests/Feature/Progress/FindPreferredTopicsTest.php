<?php

declare(strict_types=1);

namespace Tests\Feature\Progress;

use App\Data\PullRequestTopic;
use App\Enums\Level;
use App\Enums\Track;
use App\Models\TopicProgress;
use App\UseCases\Progress\FindPreferredTopics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FindPreferredTopicsTest extends TestCase
{
    use RefreshDatabase;

    private FindPreferredTopics $findPreferredTopics;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-08 10:00:00');
        config(['progress.weak_topics' => ['min_reviews' => 2, 'limit' => 5]]);
        $this->findPreferredTopics = $this->app->make(FindPreferredTopics::class);
    }

    public function test_there_is_no_preferred_topic_without_progress(): void
    {
        config(['progress.weak_topic_chance' => 1.0]);

        $this->assertSame([], $this->findPreferredTopics->execute(Track::Main, Level::Dev1));
    }

    public function test_the_due_reviews_are_preferred_over_the_weak_topics(): void
    {
        config(['progress.weak_topic_chance' => 1.0]);
        $this->progress('indexes', averageScore: 2.0);
        $this->progress('caching', averageScore: 9.0, nextReviewAt: '2026-12-07 10:00:00');

        $this->assertEquals([new PullRequestTopic('database', 'caching')], $this->findPreferredTopics->execute(Track::Main, Level::Dev1));
    }

    public function test_the_weak_topics_are_preferred_when_the_chance_hits(): void
    {
        config(['progress.weak_topic_chance' => 1.0]);
        $this->progress('indexes', averageScore: 2.0);

        $this->assertEquals([new PullRequestTopic('database', 'indexes')], $this->findPreferredTopics->execute(Track::Main, Level::Dev1));
    }

    public function test_the_weak_topics_are_left_out_when_the_chance_misses(): void
    {
        config(['progress.weak_topic_chance' => 0.0]);
        $this->progress('indexes', averageScore: 2.0);

        $this->assertSame([], $this->findPreferredTopics->execute(Track::Main, Level::Dev1));
    }

    public function test_the_progress_of_another_level_is_left_out(): void
    {
        config(['progress.weak_topic_chance' => 1.0]);
        $this->progress('indexes', averageScore: 2.0, level: 'dev_2');

        $this->assertSame([], $this->findPreferredTopics->execute(Track::Main, Level::Dev1));
    }

    private function progress(string $topic, float $averageScore, ?string $nextReviewAt = null, string $level = 'dev_1'): void
    {
        TopicProgress::query()->create([
            'track' => 'main',
            'level' => $level,
            'domain' => 'database',
            'topic' => $topic,
            'correct_count' => 1,
            'wrong_count' => 1,
            'average_score' => $averageScore,
            'next_review_at' => $nextReviewAt,
        ]);
    }
}
