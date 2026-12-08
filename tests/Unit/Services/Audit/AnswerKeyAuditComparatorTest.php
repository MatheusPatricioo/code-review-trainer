<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Audit;

use App\Services\Audit\AnswerKeyAuditComparator;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class AnswerKeyAuditComparatorTest extends TestCase
{
    private AnswerKeyAuditComparator $comparator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->comparator = new AnswerKeyAuditComparator;
    }

    public function test_an_answer_key_with_every_issue_confirmed_agrees(): void
    {
        $answerKey = PullRequestExamples::answerKeyWithOneIssue();
        $issueId = $answerKey->issues[0]->id;

        $comparison = $this->comparator->compare($answerKey, [['id' => $issueId, 'exists' => true, 'explanation_correct' => true, 'notes' => '']], '');

        $this->assertSame([true, []], [$comparison->agreed, $comparison->divergences]);
    }

    public function test_an_issue_that_does_not_exist_does_not_agree(): void
    {
        $answerKey = PullRequestExamples::answerKeyWithOneIssue();
        $issue = $answerKey->issues[0];

        $comparison = $this->comparator->compare($answerKey, [['id' => $issue->id, 'exists' => false, 'explanation_correct' => false, 'notes' => 'The job is idempotent.']], '');

        $this->assertFalse($comparison->agreed);
        $this->assertSame([['type' => 'issue_not_confirmed', 'original' => $issue->title, 'audit' => 'The job is idempotent.']], $comparison->divergences);
    }

    public function test_a_wrong_explanation_does_not_agree(): void
    {
        $answerKey = PullRequestExamples::answerKeyWithOneIssue();

        $comparison = $this->comparator->compare($answerKey, [['id' => $answerKey->issues[0]->id, 'exists' => true, 'explanation_correct' => false, 'notes' => 'Wrong cause.']], '');

        $this->assertFalse($comparison->agreed);
    }

    public function test_an_issue_the_validator_did_not_check_does_not_agree(): void
    {
        $this->assertFalse($this->comparator->compare(PullRequestExamples::answerKeyWithOneIssue(), [], '')->agreed);
    }

    public function test_a_problem_missing_from_the_answer_key_does_not_agree(): void
    {
        $comparison = $this->comparator->compare(PullRequestExamples::cleanAnswerKey(), [], 'SQL injection on line 12.');

        $this->assertFalse($comparison->agreed);
        $this->assertSame([['type' => 'unlisted_problem', 'original' => null, 'audit' => 'SQL injection on line 12.']], $comparison->divergences);
    }

    public function test_a_clean_answer_key_without_unlisted_problems_agrees(): void
    {
        $this->assertTrue($this->comparator->compare(PullRequestExamples::cleanAnswerKey(), [], '  ')->agreed);
    }
}
