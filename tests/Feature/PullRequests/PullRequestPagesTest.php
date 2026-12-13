<?php

declare(strict_types=1);

namespace Tests\Feature\PullRequests;

use App\Enums\LevelExamStatus;
use App\Models\LevelExamAttempt;
use App\Models\LevelExamItem;
use App\Models\PullRequest;
use App\Repositories\PullRequestRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\LevelExamples;
use Tests\Support\PullRequestExamples;
use Tests\Support\TeachingExamples;
use Tests\TestCase;

class PullRequestPagesTest extends TestCase
{
    use RefreshDatabase;

    private PullRequest $pullRequest;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $repository = new PullRequestRepository;
        $this->pullRequest = $repository->create(PullRequestExamples::generated(), diff: '');
        $repository->markReady($this->pullRequest, 'groq/groq-model');
    }

    public function test_a_dev_1_pull_request_shows_the_review_checklist_with_hints(): void
    {
        $this->get(route('pull-requests.show', $this->pullRequest))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('checklist', 5)
            ->where('checklist.0.label', 'Segurança')
            ->has('checklist.0.hint')
            ->etc());
    }

    public function test_a_level_exam_pull_request_has_no_checklist(): void
    {
        $attempt = LevelExamAttempt::query()->create(['track' => 'main', 'level' => 'dev_1', 'status' => LevelExamStatus::InProgress]);
        LevelExamItem::query()->create([
            'level_exam_attempt_id' => $attempt->id, 'part' => 'core', 'position' => 1, 'domain' => 'async_concurrency',
            'topic' => 'job idempotency', 'difficulty' => 2, 'pull_request_id' => $this->pullRequest->id,
        ]);

        $this->get(route('pull-requests.show', $this->pullRequest))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('checklist', [])
            ->etc());
    }

    public function test_an_area_reviewed_three_times_in_a_row_without_a_mistake_leaves_the_checklist(): void
    {
        foreach (range(1, 3) as $time) {
            LevelExamples::evaluate(LevelExamples::readyPullRequest(domain: 'security', topic: 'XSS'), 9.0);
        }

        $this->get(route('pull-requests.show', $this->pullRequest))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('checklist', 4)
            ->where('checklist.0.label', 'Tratamento de erro')
            ->etc());
    }

    public function test_the_list_shows_a_pull_request_waiting_for_review(): void
    {
        $this->get(route('pull-requests.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('PullRequests/Index')
            ->where('pullRequests.0', [
                'id' => $this->pullRequest->id,
                'title' => 'Charge orders in a job',
                'url' => route('pull-requests.show', $this->pullRequest),
                'status' => 'Aguardando review',
            ])
            ->where('newPullRequestUrl', route('pull-requests.store')));
    }

    public function test_the_list_leaves_out_pull_requests_the_validator_rejected(): void
    {
        (new PullRequestRepository)->markRejected($this->pullRequest, 'groq/groq-model', 'Answer key failed.');

        $this->get(route('pull-requests.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('pullRequests', [])
            ->etc());
    }

    public function test_a_rejected_pull_request_cannot_be_opened_for_review(): void
    {
        (new PullRequestRepository)->markRejected($this->pullRequest, 'groq/groq-model', 'Answer key failed.');

        $this->get(route('pull-requests.show', $this->pullRequest))->assertNotFound();
    }

    public function test_the_list_shows_the_score_with_one_decimal_and_a_comma(): void
    {
        TeachingExamples::failedReview(['final_score' => 2.0]);

        $this->get(route('pull-requests.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('pullRequests.0.status', 'Nota 2,0')
            ->etc());
    }

    public function test_the_pull_request_page_gives_the_whole_file_as_a_diff(): void
    {
        $this->get(route('pull-requests.show', $this->pullRequest))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('pullRequest.files.0.status', 'modified')
            ->where('pullRequest.files.0.diff', fn (string $diff): bool => str_starts_with($diff, 'diff --git a/'.PullRequestExamples::FILE_PATH)
                && str_contains($diff, "-old();\n")
                && str_contains($diff, "+    public function handle(Gateway \$gateway): void\n"))
            ->etc());
    }

    public function test_the_pull_request_page_gives_the_difficulty(): void
    {
        $this->get(route('pull-requests.show', $this->pullRequest))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('pullRequest.difficulty', 2)
            ->etc());
    }

    public function test_the_pull_request_page_hides_the_domain_and_the_topic_before_the_review(): void
    {
        $this->get(route('pull-requests.show', $this->pullRequest))->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('pullRequest.domain')
            ->missing('pullRequest.topic')
            ->etc());
    }

    public function test_the_pull_request_page_gives_what_the_review_form_needs(): void
    {
        $this->get(route('pull-requests.show', $this->pullRequest))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('severities', ['blocker', 'major', 'minor', 'nit'])
            ->where('actions.1', ['value' => 'request_changes', 'label' => 'Request changes'])
            ->where('confidences', [['value' => 'sure', 'label' => 'Tenho certeza'], ['value' => 'think', 'label' => 'Acho'], ['value' => 'guessed', 'label' => 'Chutei']])
            ->where('submitUrl', route('reviews.store', $this->pullRequest))
            ->where('idleLimitSeconds', (int) config('review.idle_limit_seconds'))
            ->etc());
    }
}
