<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Reviews;

use App\Data\AcceptableAlternative;
use App\Data\AnswerKey;
use App\Data\AnswerKeyIssue;
use App\Data\LineRange;
use App\Data\ReviewComment;
use App\Enums\Severity;
use App\Services\PullRequests\LineMatcher;
use App\Services\Reviews\CommentMatcher;
use PHPUnit\Framework\TestCase;

class CommentMatcherTest extends TestCase
{
    private CommentMatcher $commentMatcher;

    private AnswerKey $answerKey;

    protected function setUp(): void
    {
        parent::setUp();

        $this->commentMatcher = new CommentMatcher(new LineMatcher(toleranceInLines: 1));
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

    public function test_a_comment_on_an_issue_line_matches_that_issue(): void
    {
        $matches = $this->commentMatcher->match($this->answerKey, [new ReviewComment('app/Example.php', 30, 'Injection here.')]);

        $this->assertSame(1, $matches[0]->issueIndex);
    }

    public function test_a_comment_within_the_tolerance_matches_the_issue(): void
    {
        $matches = $this->commentMatcher->match($this->answerKey, [new ReviewComment('app/Example.php', 9, 'Query in a loop.')]);

        $this->assertSame(0, $matches[0]->issueIndex);
    }

    public function test_a_comment_on_an_acceptable_alternative_is_marked_as_alternative(): void
    {
        $matches = $this->commentMatcher->match($this->answerKey, [new ReviewComment('app/Example.php', 20, 'Missing type.')]);

        $this->assertNull($matches[0]->issueIndex);
        $this->assertTrue($matches[0]->isAlternative);
    }

    public function test_a_comment_on_the_issue_line_of_another_file_is_a_false_positive(): void
    {
        $matches = $this->commentMatcher->match($this->answerKey, [new ReviewComment('app/Other.php', 30, 'Injection here.')]);

        $this->assertTrue($matches[0]->isFalsePositive());
    }

    public function test_a_comment_on_the_alternative_line_of_another_file_is_a_false_positive(): void
    {
        $matches = $this->commentMatcher->match($this->answerKey, [new ReviewComment('app/Other.php', 20, 'Missing type.')]);

        $this->assertTrue($matches[0]->isFalsePositive());
    }

    public function test_a_comment_elsewhere_is_a_false_positive(): void
    {
        $matches = $this->commentMatcher->match($this->answerKey, [new ReviewComment('app/Example.php', 40, 'Looks wrong.')]);

        $this->assertTrue($matches[0]->isFalsePositive());
    }

    public function test_it_keeps_one_match_per_comment_in_the_same_order(): void
    {
        $comments = [new ReviewComment('app/Example.php', 40, 'First.'), new ReviewComment('app/Example.php', 11, 'Second.')];

        $matches = $this->commentMatcher->match($this->answerKey, $comments);

        $this->assertSame('First.', $matches[0]->comment->body);
        $this->assertSame('Second.', $matches[1]->comment->body);
    }
}
