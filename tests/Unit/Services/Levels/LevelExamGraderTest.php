<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Levels;

use App\Data\ExamItemResult;
use App\Data\PullRequestTopic;
use App\Enums\ExamPart;
use App\Services\Levels\LevelExamGrader;
use Tests\TestCase;

class LevelExamGraderTest extends TestCase
{
    private LevelExamGrader $grader;

    protected function setUp(): void
    {
        parent::setUp();

        $this->grader = new LevelExamGrader(minTotal: 8.0, minAdaptive: 7.0);
    }

    public function test_the_scores_are_the_averages_of_the_core_the_adaptive_part_and_everything(): void
    {
        $grade = $this->grader->grade([$this->core(9), $this->core(7), $this->adaptive(8), $this->adaptive(10)]);

        $this->assertEquals([8.0, 9.0, 8.5], [$grade->coreScore, $grade->adaptiveScore, $grade->totalScore]);
    }

    public function test_it_passes_with_the_minimum_in_the_total_and_in_the_adaptive_part(): void
    {
        $this->assertTrue($this->grader->grade([$this->core(8), $this->adaptive(8)])->passed);
    }

    public function test_a_low_total_fails_even_with_a_good_adaptive_part(): void
    {
        $this->assertFalse($this->grader->grade([$this->core(6), $this->core(6), $this->adaptive(9)])->passed);
    }

    public function test_a_low_adaptive_part_fails_even_with_a_good_total(): void
    {
        $this->assertFalse($this->grader->grade([$this->core(10), $this->core(10), $this->core(10), $this->adaptive(6.5)])->passed);
    }

    public function test_the_failed_topics_are_those_of_the_failed_reviews_without_repeating(): void
    {
        $grade = $this->grader->grade([
            $this->core(4, 'database', 'locks'),
            $this->adaptive(5, 'database', 'locks'),
            $this->adaptive(6, 'security', 'idor'),
            $this->core(9, 'design', 'coupling'),
        ]);

        $this->assertEquals([new PullRequestTopic('database', 'locks'), new PullRequestTopic('security', 'idor')], $grade->failedTopics);
    }

    private function core(float $score, string $domain = 'database', string $topic = 'indexes'): ExamItemResult
    {
        return new ExamItemResult(ExamPart::Core, new PullRequestTopic($domain, $topic), $score, $score >= 7);
    }

    private function adaptive(float $score, string $domain = 'security', string $topic = 'xss'): ExamItemResult
    {
        return new ExamItemResult(ExamPart::Adaptive, new PullRequestTopic($domain, $topic), $score, $score >= 7);
    }
}
