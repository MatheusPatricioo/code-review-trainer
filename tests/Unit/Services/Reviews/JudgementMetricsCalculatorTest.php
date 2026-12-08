<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Reviews;

use App\Data\LineRange;
use App\Data\SubmittedComment;
use App\Enums\Severity;
use App\Services\Reviews\JudgementMetricsCalculator;
use PHPUnit\Framework\TestCase;

class JudgementMetricsCalculatorTest extends TestCase
{
    private JudgementMetricsCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = new JudgementMetricsCalculator;
    }

    public function test_noise_is_zero_without_comments(): void
    {
        $this->assertSame(0.0, $this->calculator->noiseRatio([]));
    }

    public function test_noise_is_the_number_of_nits_for_each_relevant_comment(): void
    {
        $comments = [$this->comment(Severity::Nit), $this->comment(Severity::Nit), $this->comment(Severity::Blocker), $this->comment(Severity::Minor)];

        $this->assertSame(1.0, $this->calculator->noiseRatio($comments));
    }

    public function test_only_nits_count_as_noise_against_one(): void
    {
        $this->assertSame(3.0, $this->calculator->noiseRatio([$this->comment(Severity::Nit), $this->comment(Severity::Nit), $this->comment(Severity::Nit)]));
    }

    public function test_actionability_is_the_share_of_relevant_comments_with_a_suggested_fix(): void
    {
        $comments = [$this->comment(Severity::Major, 'Use a transaction.'), $this->comment(Severity::Minor), $this->comment(Severity::Nit, 'Rename it.')];

        $this->assertSame(0.5, $this->calculator->actionability($comments));
    }

    public function test_an_empty_suggested_fix_does_not_count(): void
    {
        $this->assertSame(0.0, $this->calculator->actionability([$this->comment(Severity::Major, '   ')]));
    }

    public function test_actionability_is_full_without_relevant_comments(): void
    {
        $this->assertSame(1.0, $this->calculator->actionability([$this->comment(Severity::Nit)]));
    }

    private function comment(Severity $severity, ?string $suggestedFix = null): SubmittedComment
    {
        return new SubmittedComment('app/Example.php', new LineRange(5, 5), $severity, 'Body.', $suggestedFix);
    }
}
