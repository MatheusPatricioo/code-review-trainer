<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Reviews;

use App\Data\AcceptableAlternative;
use App\Data\AnswerKey;
use App\Data\AnswerKeyIssue;
use App\Data\CommentJudgement;
use App\Data\CommentMatch;
use App\Data\GradedReview;
use App\Data\LineRange;
use App\Data\ReviewJudgement;
use App\Data\SubmittedComment;
use App\Enums\ReviewAction;
use App\Enums\Severity;
use App\Services\Reviews\JudgementMetricsCalculator;
use App\Services\Reviews\ReviewGrader;
use App\Services\Reviews\VerdictJudge;
use PHPUnit\Framework\TestCase;

class ReviewGraderTest extends TestCase
{
    private ReviewGrader $grader;

    private AnswerKey $answerKey;

    protected function setUp(): void
    {
        parent::setUp();

        $this->grader = new ReviewGrader(
            new VerdictJudge([
                'with_serious_issues' => ['request_changes'],
                'with_minor_issues_only' => ['request_changes', 'comment'],
                'without_issues' => ['approve_and_merge'],
            ]),
            new JudgementMetricsCalculator,
        );
        $this->answerKey = new AnswerKey(
            issues: [
                new AnswerKeyIssue('issue-1', 'app/Example.php', new LineRange(10, 12), Severity::Major, 'N+1 query', 'Explanation.', 'Fix.'),
                new AnswerKeyIssue('issue-2', 'app/Example.php', new LineRange(30, 30), Severity::Blocker, 'SQL injection', 'Explanation.', 'Fix.'),
            ],
            acceptableAlternatives: [new AcceptableAlternative('app/Example.php', new LineRange(20, 20), 'Alternative.')],
            distractors: [],
            conceptQuestion: null,
            consequences: null,
            expectedDeepDiveConcepts: [],
        );
    }

    public function test_an_issue_counts_as_found_when_the_line_and_the_explanation_are_right(): void
    {
        $graded = $this->grade([$this->issueMatch(0)], [new CommentJudgement(true, 0.8, 'Certo.')]);

        $this->assertSame(1, $graded->issuesFound);
        $this->assertSame(0.5, $graded->metrics->detectionRate);
        $this->assertSame('issue-1', $graded->comments[0]->matchedIssueId);
    }

    public function test_the_right_line_with_a_wrong_explanation_is_not_found_and_not_a_false_positive(): void
    {
        $graded = $this->grade([$this->issueMatch(0)], [new CommentJudgement(false, 0.4, 'Causa errada.')]);

        $this->assertSame(0, $graded->issuesFound);
        $this->assertSame(0, $graded->metrics->falsePositiveCount);
        $this->assertFalse($graded->comments[0]->explanationCorrect);
    }

    public function test_two_right_comments_on_the_same_issue_count_it_once(): void
    {
        $graded = $this->grade([$this->issueMatch(0), $this->issueMatch(0)], [new CommentJudgement(true, 1.0, ''), new CommentJudgement(true, 1.0, '')]);

        $this->assertSame(1, $graded->issuesFound);
    }

    public function test_a_comment_matching_nothing_is_a_false_positive(): void
    {
        $graded = $this->grade([$this->unmatched()], [new CommentJudgement(false, 0.5, 'Não é problema.')]);

        $this->assertSame(1, $graded->metrics->falsePositiveCount);
        $this->assertTrue($graded->comments[0]->isFalsePositive());
    }

    public function test_a_comment_on_an_acceptable_alternative_costs_nothing(): void
    {
        $graded = $this->grade([$this->alternative()], [new CommentJudgement(false, 0.5, 'Observação justa.')]);

        $this->assertSame(0, $graded->metrics->falsePositiveCount);
        $this->assertNull($graded->comments[0]->explanationCorrect);
    }

    public function test_the_explanation_score_is_the_share_of_matched_comments_explained_right(): void
    {
        $graded = $this->grade([$this->issueMatch(0), $this->issueMatch(1)], [new CommentJudgement(true, 1.0, ''), new CommentJudgement(false, 1.0, '')]);

        $this->assertSame(0.5, $graded->metrics->explanationScore);
    }

    public function test_the_severity_accuracy_compares_the_severity_of_the_comments_that_found_an_issue(): void
    {
        $graded = $this->grade(
            [$this->issueMatch(0, Severity::Major), $this->issueMatch(1, Severity::Minor)],
            [new CommentJudgement(true, 1.0, ''), new CommentJudgement(true, 1.0, '')],
        );

        $this->assertSame(0.5, $graded->metrics->severityAccuracy);
        $this->assertTrue($graded->comments[0]->severityCorrect);
        $this->assertFalse($graded->comments[1]->severityCorrect);
    }

    public function test_without_issues_found_there_is_no_severity_accuracy(): void
    {
        $this->assertNull($this->grade([], [])->metrics->severityAccuracy);
    }

    public function test_the_comment_quality_is_the_average_of_the_matched_comments(): void
    {
        $graded = $this->grade(
            [$this->issueMatch(0), $this->issueMatch(1), $this->unmatched()],
            [new CommentJudgement(true, 0.6, ''), new CommentJudgement(false, 1.0, ''), new CommentJudgement(false, 0.0, '')],
        );

        $this->assertSame(0.8, $graded->metrics->commentQuality);
    }

    public function test_the_verdict_is_judged_in_php(): void
    {
        $this->assertFalse($this->grade([], [], ReviewAction::ApproveAndMerge)->metrics->verdictCorrect);
    }

    public function test_a_pull_request_without_issues_has_nothing_to_miss(): void
    {
        $cleanAnswerKey = new AnswerKey([], [], [], null, null, []);

        $graded = $this->grader->grade($cleanAnswerKey, [], $this->judgement([]), ReviewAction::ApproveAndMerge, speedRatio: 1.0);

        $this->assertSame(1.0, $graded->metrics->detectionRate);
        $this->assertFalse($graded->metrics->hasIssues);
        $this->assertTrue($graded->metrics->verdictCorrect);
    }

    public function test_it_keeps_the_scores_judged_by_the_validator(): void
    {
        $metrics = $this->grade([], [])->metrics;

        $this->assertSame(0.7, $metrics->prioritizationScore);
        $this->assertSame(0.6, $metrics->conceptAnswerScore);
    }

    public function test_it_computes_noise_actionability_and_the_seriousness_of_the_pull_request(): void
    {
        $graded = $this->grade(
            [$this->issueMatch(0, Severity::Major, 'Eager load it.'), $this->unmatched(Severity::Nit)],
            [new CommentJudgement(true, 1.0, ''), new CommentJudgement(false, 1.0, '')],
        );

        $this->assertSame(1.0, $graded->metrics->noiseRatio);
        $this->assertSame(1.0, $graded->metrics->actionabilityScore);
        $this->assertTrue($graded->metrics->hasSeriousIssue);
    }

    public function test_it_keeps_the_speed_ratio(): void
    {
        $this->assertSame(0.75, $this->grade([], [], speedRatio: 0.75)->metrics->speedRatio);
    }

    /**
     * @param  list<CommentMatch>  $matches
     * @param  list<CommentJudgement>  $commentJudgements
     */
    private function grade(array $matches, array $commentJudgements, ReviewAction $action = ReviewAction::RequestChanges, float $speedRatio = 1.0): GradedReview
    {
        return $this->grader->grade($this->answerKey, $matches, $this->judgement($commentJudgements), $action, $speedRatio);
    }

    /**
     * @param  list<CommentJudgement>  $commentJudgements
     */
    private function judgement(array $commentJudgements): ReviewJudgement
    {
        return new ReviewJudgement($commentJudgements, prioritizationScore: 0.7, conceptAnswerScore: 0.6, conceptAnswerFeedback: 'Boa.', selfExplanationCorrect: true, selfExplanationFeedback: 'Certo.', feedback: 'Geral.', evaluatedBy: 'groq/groq-model');
    }

    private function issueMatch(int $issueIndex, Severity $severity = Severity::Major, ?string $suggestedFix = null): CommentMatch
    {
        return new CommentMatch($this->comment($severity, $suggestedFix), $issueIndex, isAlternative: false);
    }

    private function alternative(): CommentMatch
    {
        return new CommentMatch($this->comment(Severity::Minor), issueIndex: null, isAlternative: true);
    }

    private function unmatched(Severity $severity = Severity::Major): CommentMatch
    {
        return new CommentMatch($this->comment($severity), issueIndex: null, isAlternative: false);
    }

    private function comment(Severity $severity, ?string $suggestedFix = null): SubmittedComment
    {
        return new SubmittedComment('app/Example.php', new LineRange(11, 11), $severity, 'Body.', $suggestedFix);
    }
}
