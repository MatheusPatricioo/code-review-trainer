<?php

declare(strict_types=1);

namespace Tests\Unit\Services\PullRequests;

use App\Data\AcceptableAlternative;
use App\Data\AnswerKey;
use App\Data\AnswerKeyIssue;
use App\Data\BlindReviewFinding;
use App\Data\LineRange;
use App\Enums\Severity;
use App\Services\PullRequests\AnswerKeyCrossCheck;
use App\Services\PullRequests\LineMatcher;
use PHPUnit\Framework\TestCase;

class AnswerKeyCrossCheckTest extends TestCase
{
    private AnswerKeyCrossCheck $crossCheck;

    private AnswerKey $answerKeyWithOneIssue;

    protected function setUp(): void
    {
        parent::setUp();

        $this->crossCheck = new AnswerKeyCrossCheck(new LineMatcher(toleranceInLines: 1));
        $this->answerKeyWithOneIssue = new AnswerKey(
            issues: [new AnswerKeyIssue('issue-1', 'app/Example.php', new LineRange(10, 12), Severity::Major, 'N+1 query', 'Loads orders inside the loop.', 'Eager load the orders.')],
            acceptableAlternatives: [new AcceptableAlternative('app/Example.php', new LineRange(20, 20), 'Missing return type is acceptable to mention.')],
            distractors: [],
            conceptQuestion: null,
            consequences: null,
            expectedDeepDiveConcepts: [],
        );
    }

    public function test_it_accepts_when_the_validator_found_every_issue_of_the_answer_key(): void
    {
        $result = $this->crossCheck->check($this->answerKeyWithOneIssue, [$this->finding(11, 11, Severity::Major)]);

        $this->assertTrue($result->accepted);
    }

    public function test_it_rejects_when_the_validator_did_not_find_an_issue_of_the_answer_key(): void
    {
        $result = $this->crossCheck->check($this->answerKeyWithOneIssue, []);

        $this->assertFalse($result->accepted);
        $this->assertStringContainsString('N+1 query', $result->problems[0]);
    }

    public function test_it_rejects_when_the_validator_found_a_relevant_issue_the_answer_key_forgot(): void
    {
        $result = $this->crossCheck->check($this->answerKeyWithOneIssue, [
            $this->finding(11, 11, Severity::Major),
            $this->finding(30, 31, Severity::Blocker),
        ]);

        $this->assertFalse($result->accepted);
        $this->assertStringContainsString('30-31', $result->problems[0]);
    }

    public function test_it_ignores_minor_findings_the_answer_key_does_not_list(): void
    {
        $result = $this->crossCheck->check($this->answerKeyWithOneIssue, [
            $this->finding(11, 11, Severity::Major),
            $this->finding(30, 30, Severity::Minor),
        ]);

        $this->assertTrue($result->accepted);
    }

    public function test_it_accepts_a_relevant_finding_listed_as_an_acceptable_alternative(): void
    {
        $result = $this->crossCheck->check($this->answerKeyWithOneIssue, [
            $this->finding(11, 11, Severity::Major),
            $this->finding(20, 20, Severity::Major),
        ]);

        $this->assertTrue($result->accepted);
    }

    public function test_it_accepts_a_clean_pull_request_when_the_validator_found_nothing_relevant(): void
    {
        $result = $this->crossCheck->check(new AnswerKey([], [], [], null, null, []), [$this->finding(5, 5, Severity::Minor)]);

        $this->assertTrue($result->accepted);
    }

    public function test_it_rejects_a_clean_pull_request_when_the_validator_found_a_relevant_issue(): void
    {
        $result = $this->crossCheck->check(new AnswerKey([], [], [], null, null, []), [$this->finding(5, 6, Severity::Major)]);

        $this->assertFalse($result->accepted);
    }

    private function finding(int $lineStart, int $lineEnd, Severity $severity): BlindReviewFinding
    {
        return new BlindReviewFinding(new LineRange($lineStart, $lineEnd), $severity, 'Validator explanation.');
    }
}
