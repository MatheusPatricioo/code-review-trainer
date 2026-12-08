<?php

declare(strict_types=1);

namespace Tests\Feature\Reviews;

use App\Data\LineRange;
use App\Data\ReviewSubmission;
use App\Data\SubmittedComment;
use App\Enums\ReviewAction;
use App\Enums\ReviewStatus;
use App\Enums\Severity;
use App\Exceptions\PullRequestAlreadyReviewedException;
use App\Models\PullRequest;
use App\Models\Review;
use App\Repositories\PullRequestRepository;
use App\UseCases\Reviews\SubmitReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class SubmitReviewTest extends TestCase
{
    use RefreshDatabase;

    private PullRequest $pullRequest;

    private SubmitReview $submitReview;

    protected function setUp(): void
    {
        parent::setUp();

        $repository = new PullRequestRepository;
        $this->pullRequest = $repository->create(PullRequestExamples::generated(), diff: "--- a/x\n+++ b/x\n-old\n+new\n");
        $repository->markReady($this->pullRequest, 'groq/groq-model');
        $this->submitReview = $this->app->make(SubmitReview::class);
    }

    public function test_it_saves_the_action_the_general_comment_and_the_time_spent(): void
    {
        $review = $this->submit(ReviewAction::RequestChanges, timeSpentSeconds: 300);

        $this->assertSame(ReviewAction::RequestChanges, $review->action);
        $this->assertSame('Fix the double charge first.', $review->general_comment);
        $this->assertSame(300, $review->time_spent_seconds);
    }

    public function test_it_saves_the_reference_time_and_the_speed_ratio(): void
    {
        // (120 + 2 changed lines x 6 + 1 file x 60) x dev_1 1.0 x difficulty 2 (1.1) = 211
        $review = $this->submit(ReviewAction::RequestChanges, timeSpentSeconds: 422);

        $this->assertSame(211, $review->reference_time_seconds);
        $this->assertSame(2.0, $review->speed_ratio);
    }

    public function test_it_saves_each_comment_with_file_lines_severity_and_suggested_fix(): void
    {
        $comment = $this->submit(ReviewAction::RequestChanges)->comments()->sole();

        $this->assertSame(PullRequestExamples::FILE_PATH, $comment->file);
        $this->assertSame(5, $comment->line_start);
        $this->assertSame(7, $comment->line_end);
        $this->assertSame(Severity::Blocker, $comment->severity);
        $this->assertSame('A retry charges the customer twice.', $comment->body);
        $this->assertSame('Store the charge id.', $comment->suggested_fix);
    }

    public function test_it_shows_the_consequence_of_the_action_from_the_answer_key(): void
    {
        $this->assertSame('Customers charged twice.', $this->submit(ReviewAction::ApproveAndMerge)->consequence);
    }

    public function test_it_asks_the_concept_question_of_the_answer_key(): void
    {
        $review = $this->submit(ReviewAction::RequestChanges);

        $this->assertSame('Why must a charging job be idempotent?', $review->conceptQuestion->question);
        $this->assertSame(ReviewStatus::AwaitingConceptAnswer, $review->status);
    }

    public function test_it_does_not_evaluate_anything_yet(): void
    {
        $review = $this->submit(ReviewAction::RequestChanges);

        $this->assertNull($review->final_score);
        $this->assertNull($review->comments()->sole()->is_false_positive);
    }

    public function test_a_pull_request_is_reviewed_only_once(): void
    {
        $this->submit(ReviewAction::RequestChanges);

        $this->expectException(PullRequestAlreadyReviewedException::class);

        $this->submit(ReviewAction::ApproveAndMerge);
    }

    private function submit(ReviewAction $action, int $timeSpentSeconds = 120): Review
    {
        return $this->submitReview->execute($this->pullRequest->fresh(), new ReviewSubmission(
            $action,
            'Fix the double charge first.',
            [new SubmittedComment(PullRequestExamples::FILE_PATH, new LineRange(5, 7), Severity::Blocker, 'A retry charges the customer twice.', 'Store the charge id.')],
            $timeSpentSeconds,
        ));
    }
}
