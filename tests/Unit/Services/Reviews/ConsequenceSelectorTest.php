<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Reviews;

use App\Enums\ReviewAction;
use App\Services\Reviews\ConsequenceSelector;
use PHPUnit\Framework\TestCase;
use Tests\Support\PullRequestExamples;

class ConsequenceSelectorTest extends TestCase
{
    private ConsequenceSelector $selector;

    protected function setUp(): void
    {
        parent::setUp();

        $this->selector = new ConsequenceSelector;
    }

    public function test_merging_a_pull_request_with_an_issue_shows_the_incident(): void
    {
        $this->assertSame('Customers charged twice.', $this->selector->select(ReviewAction::ApproveAndMerge, PullRequestExamples::answerKeyWithOneIssue()));
    }

    public function test_requesting_changes_on_a_pull_request_with_an_issue_shows_the_author_reply(): void
    {
        $this->assertSame('The author adds an idempotency key.', $this->selector->select(ReviewAction::RequestChanges, PullRequestExamples::answerKeyWithOneIssue()));
    }

    public function test_commenting_on_a_pull_request_with_an_issue_shows_what_happens_next(): void
    {
        $this->assertSame('The bug ships later.', $this->selector->select(ReviewAction::Comment, PullRequestExamples::answerKeyWithOneIssue()));
    }

    public function test_merging_a_correct_pull_request_shows_the_green_pipeline(): void
    {
        $this->assertSame('Merged, pipeline green.', $this->selector->select(ReviewAction::ApproveAndMerge, PullRequestExamples::cleanAnswerKey()));
    }

    public function test_blocking_a_correct_pull_request_shows_the_cost(): void
    {
        $this->assertSame('Delivery delayed for nothing.', $this->selector->select(ReviewAction::RequestChanges, PullRequestExamples::cleanAnswerKey()));
    }

    public function test_commenting_on_a_correct_pull_request_shows_its_consequence(): void
    {
        $this->assertSame('No impact.', $this->selector->select(ReviewAction::Comment, PullRequestExamples::cleanAnswerKey()));
    }
}
