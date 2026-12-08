<?php

declare(strict_types=1);

namespace Tests\Unit\Data;

use App\Data\AnswerKey;
use PHPUnit\Framework\TestCase;
use Tests\Support\PullRequestExamples;

class AnswerKeyTest extends TestCase
{
    public function test_it_is_stored_with_the_keys_of_the_spec(): void
    {
        $stored = PullRequestExamples::answerKeyWithOneIssue()->toArray();

        $this->assertSame(
            ['issues', 'acceptable_alternative_findings', 'distractors', 'concept_question', 'consequences', 'expected_deep_dive_concepts'],
            array_keys($stored),
        );
    }

    public function test_an_issue_is_stored_with_its_file_and_lines(): void
    {
        $issue = PullRequestExamples::answerKeyWithOneIssue()->toArray()['issues'][0];

        $this->assertSame(
            ['id' => 'issue-1', 'file' => PullRequestExamples::FILE_PATH, 'line_start' => 5, 'line_end' => 6, 'title' => 'Charge is not idempotent',
                'explanation' => 'A retry charges again.', 'severity' => 'blocker', 'fix' => 'Store the charge id.'],
            $issue,
        );
    }

    public function test_it_reads_back_what_it_stored(): void
    {
        $answerKey = PullRequestExamples::answerKeyWithOneIssue();

        $this->assertEquals($answerKey, AnswerKey::fromArray($answerKey->toArray()));
    }

    public function test_an_answer_key_with_issues_has_issues(): void
    {
        $this->assertTrue(PullRequestExamples::answerKeyWithOneIssue()->hasIssues());
    }

    public function test_a_clean_answer_key_has_no_issues(): void
    {
        $this->assertFalse(PullRequestExamples::cleanAnswerKey()->hasIssues());
    }
}
