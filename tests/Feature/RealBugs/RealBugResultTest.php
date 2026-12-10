<?php

declare(strict_types=1);

namespace Tests\Feature\RealBugs;

use App\Enums\PullRequestOrigin;
use App\Models\RealBugSource;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\InspectsInertiaPages;
use Tests\Support\TeachingExamples;
use Tests\TestCase;

class RealBugResultTest extends TestCase
{
    use InspectsInertiaPages;
    use RefreshDatabase;

    private const string SOURCE_URL = 'https://github.com/advisories/GHSA-aaaa-bbbb-cccc';

    private Review $review;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->review = TeachingExamples::failedReview();
        $source = RealBugSource::query()->create([
            'url' => self::SOURCE_URL, 'project' => 'some/shop', 'license' => 'MIT', 'content' => 'The fix.',
            'pattern_summary' => 'A retried job charged again.', 'domain' => 'async_concurrency', 'topic' => 'job idempotency',
        ]);
        $this->review->pullRequest->update(['origin' => PullRequestOrigin::RealBug, 'real_bug_source_id' => $source->id]);
    }

    public function test_the_result_of_a_real_bug_shows_where_it_happened(): void
    {
        $this->get(route('reviews.show', $this->review))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('result.realBug', ['project' => 'some/shop', 'url' => self::SOURCE_URL, 'license' => 'MIT'])
            ->etc());
    }

    public function test_the_result_of_a_generated_pull_request_has_no_real_bug(): void
    {
        $this->review->pullRequest->update(['origin' => PullRequestOrigin::Generated, 'real_bug_source_id' => null]);

        $this->get(route('reviews.show', $this->review))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('result.realBug', null)
            ->etc());
    }

    public function test_the_source_never_shows_before_the_review(): void
    {
        $this->review->delete();

        $this->assertPageDoesNotContain($this->get(route('pull-requests.show', $this->review->pull_request_id)), self::SOURCE_URL);
    }
}
