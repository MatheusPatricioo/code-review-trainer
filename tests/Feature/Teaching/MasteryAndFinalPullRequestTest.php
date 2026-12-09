<?php

declare(strict_types=1);

namespace Tests\Feature\Teaching;

use App\Contracts\LlmClient;
use App\Data\PullRequestTopic;
use App\Enums\ExerciseAnswerStatus;
use App\Enums\LessonStatus;
use App\Events\ReviewEvaluated;
use App\Jobs\GeneratePullRequestJob;
use App\Jobs\SummarizeLessonMistakeJob;
use App\Models\Lesson;
use App\Models\MistakeSummary;
use App\Models\PullRequest;
use App\Models\Review;
use App\Repositories\PullRequestRepository;
use App\UseCases\Teaching\SummarizeLessonMistake;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\PullRequestExamples;
use Tests\Support\TeachingExamples;
use Tests\TestCase;

class MasteryAndFinalPullRequestTest extends TestCase
{
    use RefreshDatabase;

    private FakeLlmClient $llmClient;

    private Lesson $lesson;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);

        $this->lesson = TeachingExamples::lesson(TeachingExamples::failedReview());
        TeachingExamples::mistakeSummary($this->lesson);
        $this->lesson->update(['explanation' => ['Explicado.'], 'explained_round' => 1]);
    }

    public function test_mastering_the_exercises_offers_the_final_pull_request(): void
    {
        $this->finishRound([true, true, true, true, true]);

        $this->get(route('lessons.show', $this->lesson))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('roundState', 'mastered')
            ->where('finalPullRequestUrl', null)
            ->etc());
    }

    public function test_not_mastering_the_exercises_offers_a_new_round(): void
    {
        $this->finishRound([true, true, true, false, true]);

        $this->get(route('lessons.show', $this->lesson))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('roundState', 'not_mastered')
            ->etc());
    }

    public function test_the_final_pull_request_reuses_a_ready_one_of_the_same_topic_and_difficulty(): void
    {
        $this->finishRound([true, true, true, true, true]);
        $sameTopic = $this->readyPullRequest(difficulty: 2);

        $this->post(route('lessons.final-pull-request', $this->lesson))->assertRedirect(route('pull-requests.show', $sameTopic));

        $lesson = $this->lesson->fresh();
        $this->assertSame([$sameTopic->id, 1], [$lesson->final_pull_request_id, $lesson->final_pull_request_round]);
    }

    public function test_a_ready_pull_request_of_another_difficulty_is_not_the_final_one(): void
    {
        $this->finishRound([true, true, true, true, true]);
        $this->readyPullRequest(difficulty: 4);

        $this->post(route('lessons.final-pull-request', $this->lesson))->assertRedirect(route('lessons.final-waiting', $this->lesson));

        Queue::assertPushed(GeneratePullRequestJob::class, fn (GeneratePullRequestJob $job): bool => $job->target->difficulty === 2
            && $job->target->topic->isSameAs(new PullRequestTopic('async_concurrency', 'job idempotency')));
    }

    public function test_the_waiting_page_opens_the_final_pull_request_when_it_is_ready(): void
    {
        $this->finishRound([true, true, true, true, true]);
        $this->post(route('lessons.final-pull-request', $this->lesson));
        $generated = $this->readyPullRequest(difficulty: 2);

        $this->get(route('lessons.final-waiting', $this->lesson))->assertRedirect(route('pull-requests.show', $generated));

        $this->assertSame($generated->id, $this->lesson->fresh()->final_pull_request_id);
    }

    public function test_the_final_pull_request_needs_the_exercises_mastered(): void
    {
        $this->finishRound([true, true, true, false, true]);
        $this->readyPullRequest(difficulty: 2);

        $this->post(route('lessons.final-pull-request', $this->lesson))->assertRedirect(route('lessons.show', $this->lesson));

        $this->assertNull($this->lesson->fresh()->final_pull_request_id);
    }

    public function test_the_lesson_page_leads_to_the_final_pull_request_while_it_is_not_reviewed(): void
    {
        $this->finishRound([true, true, true, true, true]);
        $finalPullRequest = $this->readyPullRequest(difficulty: 2);
        $this->lesson->update(['final_pull_request_id' => $finalPullRequest->id, 'final_pull_request_round' => 1]);

        $this->get(route('lessons.show', $this->lesson))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('finalPullRequestUrl', route('pull-requests.show', $finalPullRequest))
            ->etc());
    }

    public function test_passing_the_final_pull_request_masters_the_lesson(): void
    {
        $finalReview = $this->reviewFinalPullRequest(passed: true);

        ReviewEvaluated::dispatch($finalReview);

        $lesson = $this->lesson->fresh();
        $this->assertSame(LessonStatus::Mastered, $lesson->status);
        $this->assertNotNull($lesson->mastered_at);
    }

    public function test_passing_the_final_pull_request_overcomes_the_summaries_of_the_topic(): void
    {
        $otherLesson = TeachingExamples::lesson(TeachingExamples::failedReview(), ['topic' => 'n+1 queries', 'domain' => 'database']);
        $otherTopicSummary = TeachingExamples::mistakeSummary($otherLesson);
        $earlierSameTopic = MistakeSummary::query()->create([
            'domain' => 'async_concurrency', 'topic' => 'job idempotency', 'what_went_wrong' => ['x'], 'why_it_matters' => 'y',
            'what_to_know' => ['z'], 'how_to_recognize' => ['w'], 'generated_by' => 'ollama/qwen',
        ]);

        ReviewEvaluated::dispatch($this->reviewFinalPullRequest(passed: true));

        $this->assertTrue($this->lesson->mistakeSummaries()->sole()->overcome);
        $this->assertTrue($earlierSameTopic->fresh()->overcome);
        $this->assertFalse($otherTopicSummary->fresh()->overcome);
    }

    public function test_after_mastering_the_lesson_the_page_goes_back_to_the_pull_requests(): void
    {
        ReviewEvaluated::dispatch($this->reviewFinalPullRequest(passed: true));

        $this->get(route('lessons.show', $this->lesson))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('lesson.status', 'mastered')
            ->where('urls.nextPullRequest', route('pull-requests.store'))
            ->etc());
    }

    public function test_failing_the_final_pull_request_starts_a_new_round(): void
    {
        ReviewEvaluated::dispatch($this->reviewFinalPullRequest(passed: false));

        $lesson = $this->lesson->fresh();
        $this->assertSame([LessonStatus::InProgress, 2], [$lesson->status, $lesson->round]);
        Queue::assertPushed(SummarizeLessonMistakeJob::class);
    }

    public function test_the_summary_after_a_failed_final_pull_request_is_about_that_review(): void
    {
        $finalReview = $this->reviewFinalPullRequest(passed: false);
        ReviewEvaluated::dispatch($finalReview);
        $this->llmClient->queueJsonResponse(TeachingExamples::summaryPayload());

        $summary = $this->app->make(SummarizeLessonMistake::class)->execute($this->lesson->fresh());

        $this->assertSame(2, $summary->round);
        $this->assertEquals([$finalReview->id], $summary->reviews()->pluck('reviews.id')->all());
        $this->assertStringContainsString('the final pull request of the lesson', $this->llmClient->receivedRequests()[0]->userPrompt);
    }

    public function test_starting_a_new_round_after_the_exercises_moves_to_the_next_round(): void
    {
        $this->finishRound([true, true, true, false, true]);

        $this->post(route('lessons.next-round', $this->lesson))->assertRedirect(route('lessons.show', $this->lesson));

        $this->assertSame(2, $this->lesson->fresh()->round);
        Queue::assertPushed(SummarizeLessonMistakeJob::class);
    }

    public function test_a_new_round_needs_the_exercises_not_mastered(): void
    {
        $this->finishRound([true, true, true, true, true]);

        $this->post(route('lessons.next-round', $this->lesson));

        $this->assertSame(1, $this->lesson->fresh()->round);
    }

    public function test_the_summary_after_the_exercises_is_about_the_ones_i_got_wrong(): void
    {
        $this->finishRound([true, true, true, false, true]);
        $this->lesson->exercises()->where('position', 4)->update(['statement' => 'Escreva o teste do retry.', 'answer' => 'MY_WRONG_TEST', 'feedback' => 'Não testa o retry.']);
        $this->post(route('lessons.next-round', $this->lesson));
        $this->llmClient->queueJsonResponse(TeachingExamples::summaryPayload());

        $this->app->make(SummarizeLessonMistake::class)->execute($this->lesson->fresh());

        $userPrompt = $this->llmClient->receivedRequests()[0]->userPrompt;
        $this->assertStringContainsString('Escreva o teste do retry.', $userPrompt);
        $this->assertStringContainsString('MY_WRONG_TEST', $userPrompt);
        $this->assertStringContainsString('Não testa o retry.', $userPrompt);
    }

    public function test_the_failed_final_review_does_not_start_another_lesson(): void
    {
        $finalReview = $this->reviewFinalPullRequest(passed: false);

        ReviewEvaluated::dispatch($finalReview);

        $this->assertFalse($finalReview->fresh()->needs_lesson);
        $this->assertSame(1, Lesson::query()->count());
    }

    /**
     * @param  list<bool>  $rights
     */
    private function finishRound(array $rights): void
    {
        foreach ($rights as $index => $isRight) {
            TeachingExamples::exercise($this->lesson, [
                'position' => $index + 1,
                'attempts' => $isRight ? 1 : 3,
                'is_correct' => $isRight,
                'answer_status' => ExerciseAnswerStatus::Evaluated,
            ]);
        }
    }

    private function readyPullRequest(int $difficulty): PullRequest
    {
        $repository = new PullRequestRepository;
        $generated = PullRequestExamples::generated();
        $pullRequest = $repository->create($generated, diff: "--- a/x\n+++ b/x\n-old\n+new\n");
        $pullRequest->update(['difficulty' => $difficulty]);
        $repository->markReady($pullRequest, 'groq/groq-model');

        return $pullRequest->fresh();
    }

    private function reviewFinalPullRequest(bool $passed): Review
    {
        $this->finishRound([true, true, true, true, true]);
        $finalReview = $passed ? TeachingExamples::passedReview() : TeachingExamples::failedReview();
        $this->lesson->update(['final_pull_request_id' => $finalReview->pull_request_id, 'final_pull_request_round' => 1]);

        return $finalReview;
    }
}
