<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Reviews;

use App\Data\CommentMatch;
use App\Data\ExplanationJudgement;
use App\Data\ReviewComment;
use App\Enums\CommentResult;
use App\Enums\ReviewVerdict;
use App\Services\Reviews\LegacyReviewScoreCalculator;
use App\Services\Reviews\ReviewGrader;
use PHPUnit\Framework\TestCase;

class ReviewGraderTest extends TestCase
{
    private ReviewGrader $grader;

    protected function setUp(): void
    {
        parent::setUp();

        $this->grader = new ReviewGrader(new LegacyReviewScoreCalculator(detectionWeight: 7.0, verdictWeight: 3.0, falsePositivePenalty: 1.5));
    }

    public function test_an_issue_counts_as_found_when_the_line_and_the_explanation_are_right(): void
    {
        $evaluation = $this->grader->grade(
            issuesTotal: 1,
            matches: [$this->issueMatch(0)],
            judgements: [0 => new ExplanationJudgement(true, 'Right.')],
            verdict: ReviewVerdict::RequestChanges,
        );

        $this->assertSame(1, $evaluation->issuesFound);
        $this->assertSame(CommentResult::Found, $evaluation->outcomes[0]->result);
        $this->assertSame(10.0, $evaluation->score);
    }

    public function test_the_right_line_with_a_wrong_explanation_is_not_found_and_not_a_false_positive(): void
    {
        $evaluation = $this->grader->grade(
            issuesTotal: 1,
            matches: [$this->issueMatch(0)],
            judgements: [0 => new ExplanationJudgement(false, 'Not the real problem.')],
            verdict: ReviewVerdict::RequestChanges,
        );

        $this->assertSame(0, $evaluation->issuesFound);
        $this->assertSame(0, $evaluation->falsePositives);
        $this->assertSame(CommentResult::WrongExplanation, $evaluation->outcomes[0]->result);
        $this->assertSame('Not the real problem.', $evaluation->outcomes[0]->feedback);
    }

    public function test_two_right_comments_on_the_same_issue_count_it_once(): void
    {
        $evaluation = $this->grader->grade(
            issuesTotal: 2,
            matches: [$this->issueMatch(0), $this->issueMatch(0)],
            judgements: [0 => new ExplanationJudgement(true, ''), 1 => new ExplanationJudgement(true, '')],
            verdict: ReviewVerdict::RequestChanges,
        );

        $this->assertSame(1, $evaluation->issuesFound);
    }

    public function test_a_comment_on_an_acceptable_alternative_costs_nothing(): void
    {
        $evaluation = $this->grader->grade(
            issuesTotal: 0,
            matches: [new CommentMatch(new ReviewComment('app/Example.php', 20, 'Alternative.'), issueIndex: null, isAlternative: true)],
            judgements: [],
            verdict: ReviewVerdict::Approve,
        );

        $this->assertSame(0, $evaluation->falsePositives);
        $this->assertSame(CommentResult::Alternative, $evaluation->outcomes[0]->result);
        $this->assertSame(10.0, $evaluation->score);
    }

    public function test_a_comment_matching_nothing_is_a_false_positive(): void
    {
        $evaluation = $this->grader->grade(
            issuesTotal: 0,
            matches: [new CommentMatch(new ReviewComment('app/Example.php', 40, 'Looks wrong.'), issueIndex: null, isAlternative: false)],
            judgements: [],
            verdict: ReviewVerdict::Approve,
        );

        $this->assertSame(1, $evaluation->falsePositives);
        $this->assertSame(8.5, $evaluation->score);
    }

    public function test_requesting_changes_is_the_right_verdict_when_there_are_issues(): void
    {
        $evaluation = $this->grader->grade(issuesTotal: 1, matches: [], judgements: [], verdict: ReviewVerdict::RequestChanges);

        $this->assertTrue($evaluation->verdictCorrect);
    }

    public function test_approving_is_the_wrong_verdict_when_there_are_issues(): void
    {
        $evaluation = $this->grader->grade(issuesTotal: 1, matches: [], judgements: [], verdict: ReviewVerdict::Approve);

        $this->assertFalse($evaluation->verdictCorrect);
    }

    public function test_approving_is_the_right_verdict_when_there_are_no_issues(): void
    {
        $evaluation = $this->grader->grade(issuesTotal: 0, matches: [], judgements: [], verdict: ReviewVerdict::Approve);

        $this->assertTrue($evaluation->verdictCorrect);
    }

    private function issueMatch(int $issueIndex): CommentMatch
    {
        return new CommentMatch(new ReviewComment('app/Example.php', 11, 'Query inside the loop.'), issueIndex: $issueIndex, isAlternative: false);
    }
}
