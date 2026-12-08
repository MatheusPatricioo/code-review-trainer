<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Audit;

use App\Data\ReviewAssessment;
use App\Services\Audit\ReviewAuditComparator;
use Tests\TestCase;

class ReviewAuditComparatorTest extends TestCase
{
    private ReviewAuditComparator $comparator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->comparator = new ReviewAuditComparator(passingScore: 7.0, scoreTolerance: 1.0);
    }

    public function test_the_same_decision_and_a_close_score_agree(): void
    {
        $comparison = $this->comparator->compare(new ReviewAssessment(8.0), new ReviewAssessment(7.0));

        $this->assertSame([true, true, []], [$comparison->auditPassed, $comparison->agreed, $comparison->divergences]);
    }

    public function test_a_different_decision_does_not_agree(): void
    {
        $comparison = $this->comparator->compare(new ReviewAssessment(7.0), new ReviewAssessment(6.5));

        $this->assertFalse($comparison->agreed);
        $this->assertContains(['type' => 'decision', 'original' => 'approved', 'audit' => 'failed'], $comparison->divergences);
    }

    public function test_a_score_difference_above_the_tolerance_does_not_agree(): void
    {
        $comparison = $this->comparator->compare(new ReviewAssessment(9.5), new ReviewAssessment(8.0));

        $this->assertFalse($comparison->agreed);
        $this->assertSame([['type' => 'score', 'original' => 9.5, 'audit' => 8.0]], $comparison->divergences);
    }

    public function test_a_score_difference_at_the_tolerance_agrees(): void
    {
        $this->assertTrue($this->comparator->compare(new ReviewAssessment(3.0), new ReviewAssessment(4.0))->agreed);
    }

    public function test_different_issues_found_are_a_divergence_without_changing_the_agreement(): void
    {
        $comparison = $this->comparator->compare(
            new ReviewAssessment(8.0, foundIssueIds: ['issue-1']),
            new ReviewAssessment(8.0, foundIssueIds: ['issue-1', 'issue-2']),
        );

        $this->assertTrue($comparison->agreed);
        $this->assertSame([['type' => 'issues_found', 'original' => ['issue-1'], 'audit' => ['issue-1', 'issue-2']]], $comparison->divergences);
    }

    public function test_the_order_of_the_issues_found_does_not_matter(): void
    {
        $comparison = $this->comparator->compare(
            new ReviewAssessment(8.0, foundIssueIds: ['issue-2', 'issue-1']),
            new ReviewAssessment(8.0, foundIssueIds: ['issue-1', 'issue-2']),
        );

        $this->assertSame([], $comparison->divergences);
    }

    public function test_different_false_positives_are_a_divergence(): void
    {
        $comparison = $this->comparator->compare(
            new ReviewAssessment(8.0, falsePositiveCommentIndexes: []),
            new ReviewAssessment(8.0, falsePositiveCommentIndexes: [1]),
        );

        $this->assertSame([['type' => 'false_positives', 'original' => [], 'audit' => [1]]], $comparison->divergences);
    }

    public function test_a_different_verdict_judgement_is_a_divergence(): void
    {
        $comparison = $this->comparator->compare(
            new ReviewAssessment(8.0, verdictCorrect: true),
            new ReviewAssessment(8.0, verdictCorrect: false),
        );

        $this->assertSame([['type' => 'verdict', 'original' => true, 'audit' => false]], $comparison->divergences);
    }

    public function test_what_the_auditor_did_not_judge_is_not_compared(): void
    {
        $comparison = $this->comparator->compare(
            new ReviewAssessment(8.0, foundIssueIds: ['issue-1'], falsePositiveCommentIndexes: [0], verdictCorrect: true),
            new ReviewAssessment(8.0),
        );

        $this->assertSame([], $comparison->divergences);
    }
}
