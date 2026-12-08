<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Levels;

use App\Data\PullRequestTopic;
use App\Services\Levels\LevelExamComposer;
use Tests\TestCase;

class LevelExamComposerTest extends TestCase
{
    private const array DOMAINS = ['fundamentals', 'design', 'architecture', 'database', 'security'];

    private LevelExamComposer $composer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->composer = new LevelExamComposer(coreSize: 3, adaptiveSize: 2);
    }

    public function test_the_first_core_takes_the_domains_in_order(): void
    {
        $this->assertSame(['fundamentals', 'design', 'architecture'], $this->composer->compose(self::DOMAINS, [], [])->coreDomains);
    }

    public function test_the_core_prefers_the_domains_least_covered_by_earlier_exams(): void
    {
        $plan = $this->composer->compose(self::DOMAINS, ['fundamentals' => 1, 'design' => 1, 'architecture' => 1], []);

        $this->assertSame(['database', 'security', 'fundamentals'], $plan->coreDomains);
    }

    public function test_the_core_never_repeats_a_domain_when_there_are_enough(): void
    {
        $plan = $this->composer->compose(self::DOMAINS, ['database' => 3], []);

        $this->assertCount(3, array_unique($plan->coreDomains));
    }

    public function test_the_core_repeats_domains_when_the_level_has_fewer_than_its_size(): void
    {
        $this->assertSame(['design', 'security', 'design'], $this->composer->compose(['design', 'security'], [], [])->coreDomains);
    }

    public function test_the_adaptive_part_takes_the_weakest_topics_first(): void
    {
        $weakTopics = [new PullRequestTopic('database', 'locks'), new PullRequestTopic('security', 'idor'), new PullRequestTopic('design', 'coupling')];

        $plan = $this->composer->compose(self::DOMAINS, [], $weakTopics);

        $this->assertEquals([new PullRequestTopic('database', 'locks'), new PullRequestTopic('security', 'idor')], $plan->adaptiveTopics);
    }

    public function test_a_weak_topic_listed_twice_counts_once(): void
    {
        $plan = $this->composer->compose(self::DOMAINS, [], [new PullRequestTopic('database', 'locks'), new PullRequestTopic('database', 'locks')]);

        $this->assertEquals([1, 1], [count($plan->adaptiveTopics), $plan->missingAdaptiveCount()]);
    }

    public function test_without_weak_topics_the_whole_adaptive_part_is_missing(): void
    {
        $this->assertSame(2, $this->composer->compose(self::DOMAINS, [], [])->missingAdaptiveCount());
    }
}
