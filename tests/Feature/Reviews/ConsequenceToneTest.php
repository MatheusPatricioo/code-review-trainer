<?php

declare(strict_types=1);

namespace Tests\Feature\Reviews;

use App\Data\ReviewSubmission;
use App\Enums\ReviewAction;
use App\Models\PullRequest;
use App\Models\Review;
use App\Repositories\PullRequestRepository;
use App\UseCases\Reviews\SubmitReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

/**
 * "What happened next" is green when the action was right and red when it was wrong, decided in PHP by the VerdictJudge.
 */
class ConsequenceToneTest extends TestCase
{
    use RefreshDatabase;

    private PullRequest $pullRequestWithSeriousIssue;

    protected function setUp(): void
    {
        parent::setUp();

        $repository = new PullRequestRepository;
        $this->pullRequestWithSeriousIssue = $repository->create(PullRequestExamples::generated(), diff: "--- a/x\n+++ b/x\n-old\n+new\n");
        $repository->markReady($this->pullRequestWithSeriousIssue, 'groq/groq-model');
    }

    public function test_approving_a_pull_request_with_a_serious_issue_is_shown_in_red(): void
    {
        $review = $this->submit(ReviewAction::ApproveAndMerge);

        $this->get(route('reviews.show', $review))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('review.consequenceTone', 'danger')
            ->etc());
    }

    public function test_requesting_changes_on_a_pull_request_with_a_serious_issue_is_shown_in_green(): void
    {
        $review = $this->submit(ReviewAction::RequestChanges);

        $this->get(route('reviews.show', $review))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('review.consequenceTone', 'success')
            ->etc());
    }

    private function submit(ReviewAction $action): Review
    {
        return app(SubmitReview::class)->execute($this->pullRequestWithSeriousIssue->fresh(), new ReviewSubmission($action, null, [], 120));
    }
}
