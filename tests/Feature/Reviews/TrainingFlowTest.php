<?php

declare(strict_types=1);

namespace Tests\Feature\Reviews;

use App\Contracts\LlmClient;
use App\Enums\CommentResult;
use App\Jobs\GeneratePullRequestJob;
use App\Models\PullRequest;
use App\Models\Review;
use App\Repositories\PullRequestRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\PullRequestExamples;
use Tests\TestCase;

class TrainingFlowTest extends TestCase
{
    use RefreshDatabase;

    private FakeLlmClient $llmClient;

    private PullRequestRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        config(['review.default_level' => 'dev_1', 'review.on_demand_wait_minutes' => 10]);
        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);
        $this->repository = new PullRequestRepository;
    }

    public function test_asking_for_a_pull_request_opens_a_ready_one_not_reviewed_yet(): void
    {
        $ready = $this->readyPullRequest();

        $this->post(route('pull-requests.store'))->assertRedirect(route('pull-requests.show', $ready));

        Queue::assertNotPushed(GeneratePullRequestJob::class);
    }

    public function test_without_a_ready_pull_request_it_generates_one_and_shows_the_waiting_page(): void
    {
        $this->post(route('pull-requests.store'))->assertRedirect(route('pull-requests.waiting'));

        Queue::assertPushed(GeneratePullRequestJob::class, fn (GeneratePullRequestJob $job): bool => $job->target->level->value === 'dev_1');
    }

    public function test_a_pull_request_still_validating_is_not_offered(): void
    {
        $this->repository->create(PullRequestExamples::generated(), diff: '');

        $this->post(route('pull-requests.store'))->assertRedirect(route('pull-requests.waiting'));
    }

    public function test_the_waiting_page_refreshes_itself_while_nothing_is_ready(): void
    {
        $this->post(route('pull-requests.store'));

        $this->get(route('pull-requests.waiting'))
            ->assertOk()
            ->assertSee('http-equiv="refresh"', escape: false);
    }

    public function test_the_waiting_page_opens_the_pull_request_once_it_is_ready(): void
    {
        $this->post(route('pull-requests.store'));
        $ready = $this->readyPullRequest();

        $this->get(route('pull-requests.waiting'))->assertRedirect(route('pull-requests.show', $ready));
    }

    public function test_the_waiting_page_gives_up_after_the_waiting_limit(): void
    {
        $this->post(route('pull-requests.store'));
        $this->travel(11)->minutes();

        $this->get(route('pull-requests.waiting'))
            ->assertRedirect(route('pull-requests.index'))
            ->assertSessionHas('error');
    }

    public function test_the_pull_request_page_shows_every_file_without_the_answer_key(): void
    {
        $ready = $this->readyPullRequest();

        $this->get(route('pull-requests.show', $ready))
            ->assertOk()
            ->assertSee(PullRequestExamples::FILE_PATH)
            ->assertSee('$gateway->charge($this->order);')
            ->assertDontSee('Charge is not idempotent')
            ->assertDontSee('A retry charges again.');
    }

    public function test_a_comment_on_the_file_and_line_of_an_issue_finds_it(): void
    {
        $ready = $this->readyPullRequest();
        $this->llmClient->queueJsonResponse(['judgements' => [['comment_index' => 0, 'correct' => true, 'feedback' => 'Certo.']]]);

        $this->post(route('reviews.store', $ready), [
            'verdict' => 'request_changes',
            'comments' => [['file' => PullRequestExamples::FILE_PATH, 'line' => 6, 'body' => 'A retry charges the customer again.']],
        ])->assertRedirect(route('pull-requests.show', $ready));

        $review = Review::query()->sole();
        $this->assertSame(1, $review->issues_found);
        $this->assertSame(PullRequestExamples::FILE_PATH, $review->comments[0]['file']);
        $this->assertSame(CommentResult::Found->value, $review->comments[0]['result']);
    }

    public function test_after_the_review_the_page_shows_the_answer_key_with_file_and_lines(): void
    {
        $ready = $this->readyPullRequest();
        $this->post(route('reviews.store', $ready), ['verdict' => 'approve']);

        $this->get(route('pull-requests.show', $ready))
            ->assertOk()
            ->assertSee('Charge is not idempotent')
            ->assertSee(PullRequestExamples::FILE_PATH.':5-6');
    }

    public function test_a_reviewed_pull_request_is_not_offered_again(): void
    {
        $ready = $this->readyPullRequest();
        $this->post(route('reviews.store', $ready), ['verdict' => 'approve']);

        $this->post(route('pull-requests.store'))->assertRedirect(route('pull-requests.waiting'));
    }

    public function test_a_comment_on_a_file_outside_the_pull_request_is_refused(): void
    {
        $ready = $this->readyPullRequest();

        $this->post(route('reviews.store', $ready), [
            'verdict' => 'request_changes',
            'comments' => [['file' => 'app/Unknown.php', 'line' => 6, 'body' => 'Wrong.']],
        ])->assertSessionHasErrors('comments.0.file');

        $this->assertSame(0, Review::query()->count());
    }

    public function test_a_comment_after_the_last_line_of_its_file_is_refused(): void
    {
        $ready = $this->readyPullRequest();

        $this->post(route('reviews.store', $ready), [
            'verdict' => 'request_changes',
            'comments' => [['file' => PullRequestExamples::FILE_PATH, 'line' => 11, 'body' => 'Wrong.']],
        ])->assertSessionHasErrors('comments.0.line');
    }

    private function readyPullRequest(): PullRequest
    {
        $pullRequest = $this->repository->create(PullRequestExamples::generated(), diff: '');
        $this->repository->markReady($pullRequest, 'groq/groq-model');

        return $pullRequest;
    }
}
