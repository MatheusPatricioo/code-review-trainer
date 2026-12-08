<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Enums\CommentResult;
use App\Models\ReviewComment;
use PHPUnit\Framework\TestCase;

class ReviewCommentTest extends TestCase
{
    public function test_a_comment_has_no_result_before_the_evaluation(): void
    {
        $this->assertNull((new ReviewComment)->result());
    }

    public function test_a_matched_comment_with_the_right_explanation_found_the_issue(): void
    {
        $this->assertSame(CommentResult::Found, (new ReviewComment(['matched_issue_id' => 'issue-1', 'explanation_correct' => true]))->result());
    }

    public function test_a_matched_comment_with_a_wrong_explanation_did_not_find_the_issue(): void
    {
        $this->assertSame(CommentResult::WrongExplanation, (new ReviewComment(['matched_issue_id' => 'issue-1', 'explanation_correct' => false]))->result());
    }

    public function test_a_comment_on_an_acceptable_finding_is_an_alternative(): void
    {
        $this->assertSame(CommentResult::Alternative, (new ReviewComment(['is_alternative' => true, 'is_false_positive' => false]))->result());
    }

    public function test_a_comment_matching_nothing_is_a_false_positive(): void
    {
        $this->assertSame(CommentResult::FalsePositive, (new ReviewComment(['is_alternative' => false, 'is_false_positive' => true]))->result());
    }
}
