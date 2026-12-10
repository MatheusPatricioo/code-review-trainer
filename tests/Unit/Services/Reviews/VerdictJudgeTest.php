<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Reviews;

use App\Data\AnswerKey;
use App\Data\AnswerKeyIssue;
use App\Data\LineRange;
use App\Enums\ReviewAction;
use App\Enums\Severity;
use App\Services\Reviews\VerdictJudge;
use PHPUnit\Framework\TestCase;

class VerdictJudgeTest extends TestCase
{
    private VerdictJudge $verdictJudge;

    protected function setUp(): void
    {
        parent::setUp();

        $this->verdictJudge = new VerdictJudge([
            'with_serious_issues' => ['request_changes'],
            'with_minor_issues_only' => ['request_changes', 'comment'],
            'without_issues' => ['approve_and_merge'],
        ]);
    }

    public function test_requesting_changes_on_a_pull_request_with_a_blocker_is_correct(): void
    {
        $this->assertTrue($this->verdictJudge->isCorrect(ReviewAction::RequestChanges, $this->answerKeyWith(Severity::Blocker)));
    }

    public function test_approving_a_pull_request_with_a_major_issue_is_wrong(): void
    {
        $this->assertFalse($this->verdictJudge->isCorrect(ReviewAction::ApproveAndMerge, $this->answerKeyWith(Severity::Major)));
    }

    public function test_only_commenting_on_a_pull_request_with_a_serious_issue_is_wrong(): void
    {
        $this->assertFalse($this->verdictJudge->isCorrect(ReviewAction::Comment, $this->answerKeyWith(Severity::Major)));
    }

    public function test_approving_a_pull_request_without_issues_is_correct(): void
    {
        $this->assertTrue($this->verdictJudge->isCorrect(ReviewAction::ApproveAndMerge, $this->answerKeyWith()));
    }

    public function test_requesting_changes_on_a_pull_request_without_issues_is_wrong(): void
    {
        $this->assertFalse($this->verdictJudge->isCorrect(ReviewAction::RequestChanges, $this->answerKeyWith()));
    }

    public function test_commenting_on_a_pull_request_without_issues_is_wrong(): void
    {
        $this->assertFalse($this->verdictJudge->isCorrect(ReviewAction::Comment, $this->answerKeyWith()));
    }

    public function test_commenting_on_a_pull_request_with_only_minor_issues_is_correct(): void
    {
        $this->assertTrue($this->verdictJudge->isCorrect(ReviewAction::Comment, $this->answerKeyWith(Severity::Minor, Severity::Nit)));
    }

    public function test_requesting_changes_on_a_pull_request_with_only_minor_issues_is_correct(): void
    {
        $this->assertTrue($this->verdictJudge->isCorrect(ReviewAction::RequestChanges, $this->answerKeyWith(Severity::Minor)));
    }

    public function test_approving_a_pull_request_with_only_minor_issues_is_wrong(): void
    {
        $this->assertFalse($this->verdictJudge->isCorrect(ReviewAction::ApproveAndMerge, $this->answerKeyWith(Severity::Minor)));
    }

    public function test_the_correct_actions_follow_what_the_pull_request_has(): void
    {
        $this->assertSame([ReviewAction::RequestChanges, ReviewAction::Comment], $this->verdictJudge->correctActions($this->answerKeyWith(Severity::Minor)));
    }

    private function answerKeyWith(Severity ...$severities): AnswerKey
    {
        $issues = array_map(
            fn (Severity $severity, int $index): AnswerKeyIssue => new AnswerKeyIssue('issue-'.($index + 1), 'app/Example.php', new LineRange(5, 5), $severity, 'Title', 'Explanation.', 'Fix.'),
            $severities,
            array_keys($severities),
        );

        return new AnswerKey($issues, [], [], null, null, []);
    }
}
