<?php

declare(strict_types=1);

namespace Tests\Unit\Services\PullRequests;

use App\Data\AnswerKey;
use App\Data\BlindReviewFinding;
use App\Data\LineRange;
use App\Enums\Severity;
use App\Services\PullRequests\AnswerKeyCrossCheck;
use App\Services\PullRequests\LineMatcher;
use PHPUnit\Framework\TestCase;
use Tests\Support\PullRequestExamples;

/**
 * The answer key from PullRequestExamples has issue-1 at lines 5-6, an acceptable alternative at line 3
 * and a distractor at line 8, all in PullRequestExamples::FILE_PATH.
 */
class AnswerKeyCrossCheckTest extends TestCase
{
    private const string FILE = PullRequestExamples::FILE_PATH;

    private AnswerKeyCrossCheck $crossCheck;

    private AnswerKey $answerKey;

    protected function setUp(): void
    {
        parent::setUp();

        $this->crossCheck = new AnswerKeyCrossCheck(new LineMatcher(toleranceInLines: 1));
        $this->answerKey = PullRequestExamples::answerKeyWithOneIssue();
    }

    public function test_it_approves_when_the_validator_found_every_issue_and_nothing_else(): void
    {
        $result = $this->crossCheck->check($this->answerKey, [$this->finding(self::FILE, 6, 6, Severity::Blocker)]);

        $this->assertTrue($result->accepted);
    }

    public function test_it_rejects_when_the_validator_did_not_find_an_issue_of_the_answer_key(): void
    {
        $result = $this->crossCheck->check($this->answerKey, []);

        $this->assertFalse($result->accepted);
        $this->assertStringContainsString('Charge is not idempotent', $result->problems[0]);
    }

    public function test_it_rejects_when_the_answer_key_forgot_a_relevant_problem(): void
    {
        $result = $this->crossCheck->check($this->answerKey, [
            $this->finding(self::FILE, 6, 6, Severity::Blocker),
            $this->finding(self::FILE, 20, 21, Severity::Major),
        ]);

        $this->assertFalse($result->accepted);
        $this->assertStringContainsString(self::FILE.':20-21', $result->problems[0]);
    }

    public function test_it_rejects_a_clean_pull_request_that_has_a_relevant_problem(): void
    {
        $result = $this->crossCheck->check(PullRequestExamples::cleanAnswerKey(), [$this->finding(self::FILE, 5, 6, Severity::Major)]);

        $this->assertFalse($result->accepted);
    }

    public function test_it_approves_a_clean_pull_request_when_the_validator_found_nothing_relevant(): void
    {
        $result = $this->crossCheck->check(PullRequestExamples::cleanAnswerKey(), [$this->finding(self::FILE, 5, 5, Severity::Minor)]);

        $this->assertTrue($result->accepted);
    }

    public function test_a_finding_on_the_same_lines_of_another_file_does_not_find_the_issue(): void
    {
        $result = $this->crossCheck->check($this->answerKey, [$this->finding('app/Other.php', 6, 6, Severity::Blocker)]);

        $this->assertFalse($result->accepted);
    }

    public function test_a_finding_close_to_the_issue_lines_finds_it(): void
    {
        $result = $this->crossCheck->check($this->answerKey, [$this->finding(self::FILE, 7, 7, Severity::Blocker)]);

        $this->assertTrue($result->accepted);
    }

    public function test_it_ignores_minor_findings_the_answer_key_does_not_list(): void
    {
        $result = $this->crossCheck->check($this->answerKey, [
            $this->finding(self::FILE, 6, 6, Severity::Blocker),
            $this->finding(self::FILE, 20, 20, Severity::Minor),
        ]);

        $this->assertTrue($result->accepted);
    }

    public function test_it_accepts_a_relevant_finding_listed_as_an_acceptable_alternative(): void
    {
        $result = $this->crossCheck->check($this->answerKey, [
            $this->finding(self::FILE, 6, 6, Severity::Blocker),
            $this->finding(self::FILE, 3, 3, Severity::Major),
        ]);

        $this->assertTrue($result->accepted);
    }

    public function test_it_rejects_when_the_validator_says_a_distractor_is_a_real_problem(): void
    {
        $result = $this->crossCheck->check(PullRequestExamples::cleanAnswerKey(), [$this->finding(self::FILE, 8, 8, Severity::Major)]);

        $this->assertFalse($result->accepted);
    }

    private function finding(string $file, int $lineStart, int $lineEnd, Severity $severity): BlindReviewFinding
    {
        return new BlindReviewFinding($file, new LineRange($lineStart, $lineEnd), $severity, 'Found by the validator.');
    }
}
