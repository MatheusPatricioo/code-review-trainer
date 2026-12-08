<?php

declare(strict_types=1);

namespace Tests\Unit\Services\PullRequests;

use App\Data\GeneratedPullRequest;
use App\Enums\Level;
use App\Enums\Severity;
use App\Exceptions\InvalidGeneratedContentException;
use App\Services\PullRequests\CodeExcerptLocator;
use App\Services\PullRequests\GeneratedPullRequestParser;
use App\Services\PullRequests\PhpSyntaxChecker;
use PHPUnit\Framework\TestCase;
use Tests\Support\PullRequestExamples;

class GeneratedPullRequestParserTest extends TestCase
{
    private GeneratedPullRequestParser $parser;

    /** @var array<string, mixed> */
    private array $payload;

    protected function setUp(): void
    {
        parent::setUp();

        $this->parser = new GeneratedPullRequestParser(new CodeExcerptLocator, new PhpSyntaxChecker);
        $this->payload = PullRequestExamples::generatorPayload();
    }

    public function test_it_keeps_the_specification_of_the_pull_request(): void
    {
        $pullRequest = $this->parse();

        $this->assertSame(Level::Dev1, $pullRequest->level);
        $this->assertSame('job idempotency', $pullRequest->topic->topic);
        $this->assertSame(2, $pullRequest->difficulty);
        $this->assertSame('fake/fake-model', $pullRequest->generatedBy);
    }

    public function test_it_keeps_each_file_before_and_after_the_change(): void
    {
        $file = $this->parse()->files[0];

        $this->assertSame(PullRequestExamples::FILE_PATH, $file->path);
        $this->assertSame('modified', $file->status);
        $this->assertSame("<?php\n\nold();\n", $file->before);
        $this->assertSame(PullRequestExamples::code(), $file->after);
    }

    public function test_an_added_file_has_nothing_before(): void
    {
        $this->payload['files'][0]['status'] = 'added';

        $this->assertSame('', $this->parse()->files[0]->before);
    }

    public function test_it_finds_the_lines_of_each_issue_in_the_file_after_the_change(): void
    {
        $issue = $this->parse()->answerKey->issues[0];

        $this->assertSame(PullRequestExamples::FILE_PATH, $issue->file);
        $this->assertSame(7, $issue->lines->start);
        $this->assertSame(7, $issue->lines->end);
    }

    public function test_it_numbers_the_issues(): void
    {
        $this->assertSame('issue-1', $this->parse()->answerKey->issues[0]->id);
    }

    public function test_it_keeps_the_issue_details(): void
    {
        $issue = $this->parse()->answerKey->issues[0];

        $this->assertSame(Severity::Blocker, $issue->severity);
        $this->assertSame('Charge is not idempotent', $issue->title);
        $this->assertSame('Store the charge id.', $issue->fix);
    }

    public function test_it_finds_the_lines_of_alternatives_and_distractors(): void
    {
        $answerKey = $this->parse()->answerKey;

        $this->assertSame(3, $answerKey->acceptableAlternatives[0]->lines->start);
        $this->assertSame(8, $answerKey->distractors[0]->lines->start);
    }

    public function test_it_keeps_the_concept_question_and_the_consequences(): void
    {
        $answerKey = $this->parse()->answerKey;

        $this->assertSame('Why must a charging job be idempotent?', $answerKey->conceptQuestion?->question);
        $this->assertSame('Customers charged twice.', $answerKey->consequences?->approveAndMerge);
    }

    public function test_it_refuses_an_issue_quoting_code_that_is_not_in_the_file(): void
    {
        $this->payload['answer_key']['issues'][0]['code_excerpt'] = '$gateway->refund($this->order);';

        $this->expectException(InvalidGeneratedContentException::class);

        $this->parse();
    }

    public function test_it_refuses_an_issue_in_a_file_that_is_not_in_the_pull_request(): void
    {
        $this->payload['answer_key']['issues'][0]['file'] = 'app/Other.php';

        $this->expectException(InvalidGeneratedContentException::class);

        $this->parse();
    }

    public function test_it_refuses_an_issue_in_a_deleted_file(): void
    {
        $this->payload['files'][] = ['path' => 'app/Old.php', 'status' => 'deleted', 'before' => "<?php\n\nold();\n", 'after' => ''];
        $this->payload['answer_key']['issues'][0]['file'] = 'app/Old.php';
        $this->payload['answer_key']['issues'][0]['code_excerpt'] = 'old();';

        $this->expectException(InvalidGeneratedContentException::class);

        $this->parse();
    }

    public function test_it_refuses_a_php_file_with_a_syntax_error(): void
    {
        $this->payload['files'][0]['after'] .= "\nfunction broken( {";

        $this->expectException(InvalidGeneratedContentException::class);

        $this->parse();
    }

    public function test_it_does_not_check_the_syntax_of_files_that_are_not_php(): void
    {
        $this->payload['files'][] = ['path' => 'Dockerfile', 'status' => 'added', 'before' => '', 'after' => "FROM php:8.3-cli\nRUN echo {"];

        $this->assertCount(2, $this->parse()->files);
    }

    public function test_it_refuses_two_files_with_the_same_path(): void
    {
        $this->payload['files'][] = $this->payload['files'][0];

        $this->expectException(InvalidGeneratedContentException::class);

        $this->parse();
    }

    public function test_a_pull_request_with_issues_needs_a_blocker_or_major_issue(): void
    {
        $this->payload['answer_key']['issues'][0]['severity'] = 'minor';

        $this->expectException(InvalidGeneratedContentException::class);

        $this->parse();
    }

    public function test_a_pull_request_meant_to_be_clean_cannot_have_issues(): void
    {
        $this->expectException(InvalidGeneratedContentException::class);

        $this->parser->parse($this->payload, PullRequestExamples::specification(withIssues: false), 'fake/fake-model');
    }

    public function test_deep_dive_concepts_are_kept_for_dev_3(): void
    {
        $this->payload['answer_key']['expected_deep_dive_concepts'] = ['at-least-once delivery'];

        $pullRequest = $this->parser->parse($this->payload, PullRequestExamples::specification(Level::Dev3), 'fake/fake-model');

        $this->assertSame(['at-least-once delivery'], $pullRequest->answerKey->expectedDeepDiveConcepts);
    }

    public function test_deep_dive_concepts_are_dropped_below_dev_3(): void
    {
        $this->payload['answer_key']['expected_deep_dive_concepts'] = ['at-least-once delivery'];

        $this->assertSame([], $this->parse()->answerKey->expectedDeepDiveConcepts);
    }

    private function parse(): GeneratedPullRequest
    {
        return $this->parser->parse($this->payload, PullRequestExamples::specification(), 'fake/fake-model');
    }
}
