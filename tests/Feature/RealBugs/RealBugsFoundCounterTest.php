<?php

declare(strict_types=1);

namespace Tests\Feature\RealBugs;

use App\Enums\PullRequestOrigin;
use App\Enums\Severity;
use App\Models\RealBugSource;
use App\Models\Review;
use App\Models\ReviewComment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\TeachingExamples;
use Tests\TestCase;

class RealBugsFoundCounterTest extends TestCase
{
    use RefreshDatabase;

    private Review $review;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->review = TeachingExamples::failedReview();
        $source = RealBugSource::query()->create([
            'url' => 'https://github.com/advisories/GHSA-aaaa-bbbb-cccc', 'project' => 'some/shop', 'license' => 'MIT', 'content' => 'The fix.',
            'pattern_summary' => 'A retried job charged again.', 'domain' => 'async_concurrency', 'topic' => 'job idempotency',
        ]);
        $this->review->pullRequest->update(['origin' => PullRequestOrigin::RealBug, 'real_bug_source_id' => $source->id]);
    }

    public function test_a_real_bug_whose_issue_i_pointed_out_counts_as_found_in_its_level(): void
    {
        $this->comment(matchedIssueId: $this->review->pullRequest->answerKey()->issues[0]->id);

        $this->get(route('profile.show'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('activities.1.level', 'Dev 1')
            ->where('activities.1.realBugsFound', 1)
            ->etc());
    }

    public function test_a_real_bug_i_missed_does_not_count(): void
    {
        $this->comment(matchedIssueId: null);

        $this->get(route('profile.show'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('activities.1.realBugsFound', 0)
            ->etc());
    }

    public function test_a_generated_pull_request_does_not_count(): void
    {
        $this->review->pullRequest->update(['origin' => PullRequestOrigin::Generated, 'real_bug_source_id' => null]);
        $this->comment(matchedIssueId: $this->review->pullRequest->answerKey()->issues[0]->id);

        $this->get(route('profile.show'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('activities.1.realBugsFound', 0)
            ->etc());
    }

    private function comment(?string $matchedIssueId): void
    {
        ReviewComment::query()->create([
            'review_id' => $this->review->id, 'position' => 0, 'file' => 'app/Jobs/ChargeOrder.php', 'line_start' => 7, 'line_end' => 7,
            'severity' => Severity::Blocker, 'body' => 'A retry charges again.', 'matched_issue_id' => $matchedIssueId,
            'explanation_correct' => true, 'is_false_positive' => $matchedIssueId === null,
        ]);
    }
}
