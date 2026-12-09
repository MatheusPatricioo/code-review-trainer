<?php

declare(strict_types=1);

namespace Tests\Feature\Teaching;

use App\Contracts\LlmClient;
use App\Enums\LlmTask;
use App\Enums\Severity;
use App\Exceptions\InvalidLlmResponseException;
use App\Jobs\SummarizeLessonMistakeJob;
use App\Models\Lesson;
use App\Models\MistakeSummary;
use App\Models\Review;
use App\Models\ReviewComment;
use App\UseCases\Teaching\SummarizeLessonMistake;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\TeachingExamples;
use Tests\TestCase;

class SummarizeLessonMistakeTest extends TestCase
{
    use RefreshDatabase;

    private FakeLlmClient $llmClient;

    private Review $review;

    private Lesson $lesson;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);

        $this->review = TeachingExamples::failedReview();
        ReviewComment::query()->create([
            'review_id' => $this->review->id,
            'position' => 1,
            'file' => 'app/Jobs/ChargeOrder.php',
            'line_start' => 9,
            'line_end' => 9,
            'severity' => Severity::Minor,
            'body' => 'This brace looks odd.',
            'is_false_positive' => true,
        ]);
        $this->lesson = TeachingExamples::lesson($this->review);
    }

    public function test_it_asks_the_summary_task(): void
    {
        $this->llmClient->queueJsonResponse(TeachingExamples::summaryPayload());

        $this->summarize();

        $this->assertSame(LlmTask::SummarizeMistake, $this->llmClient->receivedRequests()[0]->task);
    }

    public function test_it_sends_the_issue_i_missed_with_its_explanation(): void
    {
        $this->llmClient->queueJsonResponse(TeachingExamples::summaryPayload());

        $this->summarize();

        $userPrompt = $this->llmClient->receivedRequests()[0]->userPrompt;
        $this->assertStringContainsString('MISSED: Charge is not idempotent', $userPrompt);
        $this->assertStringContainsString('A retry charges again.', $userPrompt);
    }

    public function test_it_sends_my_comments_with_what_the_evaluation_decided(): void
    {
        $this->llmClient->queueJsonResponse(TeachingExamples::summaryPayload());

        $this->summarize();

        $this->assertStringContainsString('[false_positive] app/Jobs/ChargeOrder.php line 9: This brace looks odd.', $this->llmClient->receivedRequests()[0]->userPrompt);
    }

    public function test_it_sends_my_action_and_its_consequence(): void
    {
        $this->llmClient->queueJsonResponse(TeachingExamples::summaryPayload());

        $this->summarize();

        $userPrompt = $this->llmClient->receivedRequests()[0]->userPrompt;
        $this->assertStringContainsString('approve_and_merge', $userPrompt);
        $this->assertStringContainsString('Customers charged twice.', $userPrompt);
    }

    public function test_it_saves_the_summary_for_the_current_round(): void
    {
        $this->llmClient->queueJsonResponse(TeachingExamples::summaryPayload());

        $summary = $this->summarize();

        $this->assertSame(['Você aprovou um job que cobra duas vezes quando roda de novo.'], $summary->fresh()->what_went_wrong);
        $this->assertSame([1, 'async_concurrency', 'job idempotency'], [$summary->round, $summary->domain, $summary->topic]);
        $this->assertTrue($summary->lesson->is($this->lesson));
    }

    public function test_the_summary_links_to_the_failed_review(): void
    {
        $this->llmClient->queueJsonResponse(TeachingExamples::summaryPayload());

        $summary = $this->summarize();

        $this->assertEquals([$this->review->id], $summary->reviews()->pluck('reviews.id')->all());
    }

    public function test_it_keeps_whether_the_mistake_came_from_misreading_the_code(): void
    {
        $this->llmClient->queueJsonResponse([...TeachingExamples::summaryPayload(), 'misread_code' => true]);

        $this->assertTrue($this->summarize()->misread_code);
    }

    public function test_an_invalid_answer_twice_is_an_error(): void
    {
        $this->llmClient->queueJsonResponse(['mistakes' => []]);
        $this->llmClient->queueJsonResponse(['mistakes' => []]);

        $this->expectException(InvalidLlmResponseException::class);

        $this->summarize();
    }

    public function test_starting_a_lesson_prepares_the_summary_in_the_queue(): void
    {
        $this->post(route('lessons.start', TeachingExamples::failedReview(['needs_lesson' => true])));

        Queue::assertPushed(SummarizeLessonMistakeJob::class);
    }

    public function test_the_job_saves_the_summary(): void
    {
        $this->llmClient->queueJsonResponse(TeachingExamples::summaryPayload());

        $this->app->call([new SummarizeLessonMistakeJob($this->lesson->id), 'handle']);

        $this->assertSame(1, MistakeSummary::query()->count());
    }

    public function test_an_invalid_answer_in_the_job_is_kept_as_a_preparation_error(): void
    {
        $this->llmClient->queueJsonResponse(['mistakes' => []]);
        $this->llmClient->queueJsonResponse(['mistakes' => []]);

        $this->app->call([new SummarizeLessonMistakeJob($this->lesson->id), 'handle']);

        $this->assertNotNull($this->lesson->fresh()->preparation_error);
    }

    public function test_the_job_does_nothing_when_the_round_already_has_its_summary(): void
    {
        TeachingExamples::mistakeSummary($this->lesson);

        $this->app->call([new SummarizeLessonMistakeJob($this->lesson->id), 'handle']);

        $this->assertSame([], $this->llmClient->receivedRequests());
    }

    public function test_the_lesson_page_waits_for_the_summary(): void
    {
        $this->get(route('lessons.show', $this->lesson))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('preparing', 'summary')
            ->where('summary', null)
            ->etc());
    }

    public function test_the_lesson_page_shows_the_summary_first(): void
    {
        TeachingExamples::mistakeSummary($this->lesson);

        $this->get(route('lessons.show', $this->lesson))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('summary.whatWentWrong.0', 'Você aprovou um PR com SQL injection.')
            ->has('summary.whyItMatters')
            ->has('summary.whatToKnow')
            ->has('summary.howToRecognize')
            ->etc());
    }

    public function test_a_preparation_error_offers_to_try_again(): void
    {
        $this->lesson->update(['preparation_error' => 'The model answered invalid JSON twice.']);

        $this->get(route('lessons.show', $this->lesson))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('preparationError', 'The model answered invalid JSON twice.')
            ->where('preparing', null)
            ->where('urls.prepareAgain', route('lessons.prepare-again', $this->lesson))
            ->etc());
    }

    public function test_trying_again_clears_the_error_and_prepares_again(): void
    {
        $this->lesson->update(['preparation_error' => 'The model answered invalid JSON twice.']);

        $this->post(route('lessons.prepare-again', $this->lesson))->assertRedirect(route('lessons.show', $this->lesson));

        $this->assertNull($this->lesson->fresh()->preparation_error);
        Queue::assertPushed(SummarizeLessonMistakeJob::class);
    }

    private function summarize(): MistakeSummary
    {
        return $this->app->make(SummarizeLessonMistake::class)->execute($this->lesson);
    }
}
