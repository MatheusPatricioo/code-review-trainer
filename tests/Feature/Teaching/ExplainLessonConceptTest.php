<?php

declare(strict_types=1);

namespace Tests\Feature\Teaching;

use App\Contracts\LlmClient;
use App\Enums\Level;
use App\Enums\LlmTask;
use App\Exceptions\InvalidLlmResponseException;
use App\Jobs\ExplainLessonConceptJob;
use App\Jobs\SummarizeLessonMistakeJob;
use App\Models\Lesson;
use App\UseCases\Teaching\ExplainLessonConcept;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\TeachingExamples;
use Tests\TestCase;

class ExplainLessonConceptTest extends TestCase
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
    }

    public function test_it_asks_the_explanation_task(): void
    {
        $this->llmClient->queueJsonResponse(TeachingExamples::explanationPayload());

        $this->explain();

        $this->assertSame(LlmTask::ExplainConcept, $this->llmClient->receivedRequests()[0]->task);
    }

    public function test_it_explains_at_the_depth_of_my_level(): void
    {
        $this->llmClient->queueJsonResponse(TeachingExamples::explanationPayload());

        $this->explain();

        $this->assertStringContainsString(Level::Dev1->explanationDepth(), $this->llmClient->receivedRequests()[0]->systemPrompt);
    }

    public function test_it_sends_the_topic_and_the_mistake_summary(): void
    {
        $this->llmClient->queueJsonResponse(TeachingExamples::explanationPayload());

        $this->explain();

        $userPrompt = $this->llmClient->receivedRequests()[0]->userPrompt;
        $this->assertStringContainsString('job idempotency', $userPrompt);
        $this->assertStringContainsString('Você aprovou um PR com SQL injection.', $userPrompt);
        $this->assertStringContainsString('Um placeholder separa o dado do comando.', $userPrompt);
    }

    public function test_the_first_round_keeps_the_explanation_as_messages(): void
    {
        $this->llmClient->queueJsonResponse(TeachingExamples::explanationPayload());

        $this->explain();

        $this->assertSame(['Um job pode rodar duas vezes.', 'Por isso, guarde uma chave de idempotência.'], $this->lesson->fresh()->explanationMessages());
    }

    public function test_a_later_round_keeps_a_reinforcement_and_the_first_explanation(): void
    {
        $this->lesson->update(['explanation' => ['Primeira explicação.'], 'explained_round' => 1, 'round' => 2]);
        TeachingExamples::mistakeSummary($this->lesson, ['round' => 2]);
        $this->llmClient->queueJsonResponse(['messages' => ['Reforço.']]);

        $this->explain();

        $lesson = $this->lesson->fresh();
        $this->assertSame(['Primeira explicação.'], $lesson->explanationMessages());
        $this->assertSame(['Reforço.'], $lesson->reinforcementMessages());
    }

    public function test_a_later_round_asks_for_a_reinforcement(): void
    {
        $this->lesson->update(['explanation' => ['Primeira explicação.'], 'explained_round' => 1, 'round' => 2]);
        TeachingExamples::mistakeSummary($this->lesson, ['round' => 2]);
        $this->llmClient->queueJsonResponse(['messages' => ['Reforço.']]);

        $this->explain();

        $this->assertStringContainsString('Primeira explicação.', $this->llmClient->receivedRequests()[0]->userPrompt);
    }

    public function test_an_invalid_answer_twice_is_an_error(): void
    {
        $this->llmClient->queueJsonResponse(['messages' => []]);
        $this->llmClient->queueJsonResponse(['messages' => []]);

        $this->expectException(InvalidLlmResponseException::class);

        $this->explain();
    }

    public function test_the_summary_job_goes_on_to_the_explanation(): void
    {
        $lesson = TeachingExamples::lesson(TeachingExamples::failedReview());
        $this->llmClient->queueJsonResponse(TeachingExamples::summaryPayload());

        $this->app->call([new SummarizeLessonMistakeJob($lesson->id), 'handle']);

        Queue::assertPushed(ExplainLessonConceptJob::class, fn (ExplainLessonConceptJob $job): bool => $job->lessonId === $lesson->id);
    }

    public function test_the_job_saves_the_explanation(): void
    {
        $this->llmClient->queueJsonResponse(TeachingExamples::explanationPayload());

        $this->app->call([new ExplainLessonConceptJob($this->lesson->id), 'handle']);

        $this->assertSame(1, $this->lesson->fresh()->explained_round);
    }

    public function test_the_job_does_nothing_when_the_round_is_already_explained(): void
    {
        $this->lesson->update(['explanation' => ['Já explicado.'], 'explained_round' => 1]);

        $this->app->call([new ExplainLessonConceptJob($this->lesson->id), 'handle']);

        $this->assertSame([], $this->llmClient->receivedRequests());
    }

    public function test_an_invalid_answer_in_the_job_is_kept_as_a_preparation_error(): void
    {
        $this->llmClient->queueJsonResponse(['messages' => []]);
        $this->llmClient->queueJsonResponse(['messages' => []]);

        $this->app->call([new ExplainLessonConceptJob($this->lesson->id), 'handle']);

        $this->assertNotNull($this->lesson->fresh()->preparation_error);
    }

    public function test_trying_again_after_the_summary_goes_on_from_the_explanation(): void
    {
        $this->lesson->update(['preparation_error' => 'Invalid JSON twice.']);

        $this->post(route('lessons.prepare-again', $this->lesson));

        Queue::assertPushed(ExplainLessonConceptJob::class);
        Queue::assertNotPushed(SummarizeLessonMistakeJob::class);
    }

    public function test_the_lesson_page_waits_for_the_explanation_after_the_summary(): void
    {
        $this->get(route('lessons.show', $this->lesson))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Teaching/Lesson')
            ->where('preparing', 'explanation')
            ->etc());
    }

    public function test_the_lesson_page_shows_the_explanation_after_the_summary(): void
    {
        $this->lesson->update(['explanation' => ['Um job pode rodar duas vezes.'], 'explained_round' => 1]);

        $this->get(route('lessons.show', $this->lesson))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('summary')
            ->where('explanation.messages', ['Um job pode rodar duas vezes.'])
            ->etc());
    }

    private function explain(): void
    {
        $this->app->make(ExplainLessonConcept::class)->execute($this->lesson->fresh());
    }
}
