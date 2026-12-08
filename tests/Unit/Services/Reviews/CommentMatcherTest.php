<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Reviews;

use App\Data\AcceptableAlternative;
use App\Data\AnswerKey;
use App\Data\AnswerKeyIssue;
use App\Data\CommentMatch;
use App\Data\Distractor;
use App\Data\LineRange;
use App\Data\SubmittedComment;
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

        $this->commentMatcher = new CommentMatcher(new LineMatcher(toleranceInLines: 2));
        $this->answerKey = new AnswerKey(
            issues: [
                new AnswerKeyIssue('issue-1', 'app/Example.php', new LineRange(10, 12), Severity::Major, 'N+1 query', 'Explanation.', 'Fix.'),
                new AnswerKeyIssue('issue-2', 'app/Example.php', new LineRange(30, 30), Severity::Blocker, 'SQL injection', 'Explanation.', 'Fix.'),
                new AnswerKeyIssue('issue-3', 'app/Example.php', new LineRange(32, 32), Severity::Minor, 'Magic number', 'Explanation.', 'Fix.'),
            ],
            acceptableAlternatives: [new AcceptableAlternative('app/Example.php', new LineRange(20, 20), 'Alternative.')],
            distractors: [new Distractor('app/Example.php', new LineRange(28, 28), 'Looks wrong but is correct.')],
            conceptQuestion: null,
            consequences: null,
            expectedDeepDiveConcepts: [],
        );
    }

    public function test_a_comment_on_an_issue_line_matches_that_issue(): void
    {
        $this->assertSame(1, $this->matchOf('app/Example.php', 30, 30)->issueIndex);
    }

    public function test_a_comment_within_the_tolerance_matches_the_issue(): void
    {
        $this->assertSame(0, $this->matchOf('app/Example.php', 8, 8)->issueIndex);
    }

    public function test_a_comment_just_outside_the_tolerance_is_a_false_positive(): void
    {
        $this->assertTrue($this->matchOf('app/Example.php', 7, 7)->isFalsePositive());
    }

    public function test_a_comment_on_a_range_that_overlaps_the_issue_matches_it(): void
    {
        $this->assertSame(0, $this->matchOf('app/Example.php', 4, 11)->issueIndex);
    }

    public function test_a_comment_on_a_distractor_near_an_issue_is_a_false_positive(): void
    {
        $this->assertTrue($this->matchOf('app/Example.php', 28, 28)->isFalsePositive());
    }

    public function test_a_comment_covering_a_distractor_and_an_issue_matches_the_issue(): void
    {
        $this->assertSame(1, $this->matchOf('app/Example.php', 28, 30)->issueIndex);
    }

    public function test_an_issue_on_the_exact_lines_wins_over_a_nearby_one(): void
    {
        $this->assertSame(2, $this->matchOf('app/Example.php', 32, 32)->issueIndex);
    }

    public function test_a_comment_on_an_acceptable_alternative_is_marked_as_alternative(): void
    {
        $match = $this->matchOf('app/Example.php', 20, 20);

        $this->assertNull($match->issueIndex);
        $this->assertTrue($match->isAlternative);
    }

    public function test_a_comment_on_the_issue_line_of_another_file_is_a_false_positive(): void
    {
        $this->assertTrue($this->matchOf('app/Other.php', 30, 30)->isFalsePositive());
    }

    public function test_a_comment_on_the_alternative_line_of_another_file_is_a_false_positive(): void
    {
        $this->assertTrue($this->matchOf('app/Other.php', 20, 20)->isFalsePositive());
    }

    public function test_a_comment_elsewhere_is_a_false_positive(): void
    {
        $this->assertTrue($this->matchOf('app/Example.php', 40, 40)->isFalsePositive());
    }

    public function test_it_keeps_one_match_per_comment_in_the_same_order(): void
    {
        $matches = $this->commentMatcher->match($this->answerKey, [$this->comment('app/Example.php', 40, 40, 'First.'), $this->comment('app/Example.php', 11, 11, 'Second.')]);

        $this->assertSame('First.', $matches[0]->comment->body);
        $this->assertSame('Second.', $matches[1]->comment->body);
    }

    private function matchOf(string $file, int $lineStart, int $lineEnd): CommentMatch
    {
        return $this->commentMatcher->match($this->answerKey, [$this->comment($file, $lineStart, $lineEnd)])[0];
    }

    private function comment(string $file, int $lineStart, int $lineEnd, string $body = 'Body.'): SubmittedComment
    {
        return new SubmittedComment($file, new LineRange($lineStart, $lineEnd), Severity::Major, $body, null);
    }
}
