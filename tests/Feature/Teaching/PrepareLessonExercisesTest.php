<?php

declare(strict_types=1);

namespace Tests\Feature\Teaching;

use App\Contracts\CodeRunner;
use App\Contracts\LlmClient;
use App\Data\ExerciseSlot;
use App\Enums\ExerciseStatus;
use App\Enums\ExerciseType;
use App\Jobs\ExplainLessonConceptJob;
use App\Jobs\GenerateLessonExerciseJob;
use App\Models\Exercise;
use App\Models\Lesson;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Fakes\FakeCodeRunner;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\ReadingExamples;
use Tests\Support\TeachingExamples;
use Tests\TestCase;

class PrepareLessonExercisesTest extends TestCase
{
    use RefreshDatabase;

    private FakeLlmClient $llmClient;

    private FakeCodeRunner $codeRunner;

    private Lesson $lesson;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);
        $this->codeRunner = new FakeCodeRunner;
        $this->app->instance(CodeRunner::class, $this->codeRunner);

        $this->lesson = TeachingExamples::lesson(TeachingExamples::failedReview(), ['difficulty' => 3]);
        TeachingExamples::mistakeSummary($this->lesson);
    }

    public function test_the_explanation_job_goes_on_to_the_five_exercises(): void
    {
        $this->llmClient->queueJsonResponse(TeachingExamples::explanationPayload());

        $this->app->call([new ExplainLessonConceptJob($this->lesson->id), 'handle']);

        Queue::assertPushed(GenerateLessonExerciseJob::class, 5);
    }

    public function test_each_exercise_job_gets_its_slot_of_the_ramp(): void
    {
        $this->llmClient->queueJsonResponse(TeachingExamples::explanationPayload());

        $this->app->call([new ExplainLessonConceptJob($this->lesson->id), 'handle']);

        Queue::assertPushed(GenerateLessonExerciseJob::class, fn (GenerateLessonExerciseJob $job): bool => $job->slot->position === 5
            && $job->slot->type === ExerciseType::FixCode
            && $job->slot->difficulty === 3);
    }

    public function test_trying_again_after_the_explanation_prepares_only_the_missing_exercises(): void
    {
        $this->lesson->update(['explanation' => ['Explicado.'], 'explained_round' => 1, 'preparation_error' => 'Exercise 2 failed.']);
        foreach ([1, 3, 4, 5] as $position) {
            TeachingExamples::exercise($this->lesson, ['position' => $position]);
        }

        $this->post(route('lessons.prepare-again', $this->lesson));

        Queue::assertPushed(GenerateLessonExerciseJob::class, 1);
        Queue::assertPushed(GenerateLessonExerciseJob::class, fn (GenerateLessonExerciseJob $job): bool => $job->slot->position === 2);
    }

    public function test_the_job_saves_a_ready_exercise(): void
    {
        $this->generatesConceptThatChecksOut();

        $this->runJob(TeachingExamples::slot(ExerciseType::Concept, position: 1));

        $this->assertSame(ExerciseStatus::Ready, Exercise::query()->sole()->status);
    }

    public function test_a_discarded_exercise_is_generated_again(): void
    {
        $this->llmClient->queueJsonResponse(TeachingExamples::generatorPayload(ExerciseType::Concept));
        $this->llmClient->queueJsonResponse(TeachingExamples::validatorApproval(false, 'Off topic.'));

        $this->runJob(TeachingExamples::slot(ExerciseType::Concept, position: 1));

        Queue::assertPushed(GenerateLessonExerciseJob::class, fn (GenerateLessonExerciseJob $job): bool => $job->attempt === 2);
    }

    public function test_an_invalid_answer_is_generated_again(): void
    {
        $this->llmClient->queueJsonResponse(['statement' => '']);
        $this->llmClient->queueJsonResponse(['statement' => '']);

        $this->runJob(TeachingExamples::slot(ExerciseType::Concept, position: 1));

        Queue::assertPushed(GenerateLessonExerciseJob::class, fn (GenerateLessonExerciseJob $job): bool => $job->attempt === 2);
    }

    public function test_after_the_last_attempt_the_lesson_keeps_a_preparation_error(): void
    {
        $this->llmClient->queueJsonResponse(TeachingExamples::generatorPayload(ExerciseType::Concept));
        $this->llmClient->queueJsonResponse(TeachingExamples::validatorApproval(false, 'Off topic.'));

        $this->runJob(TeachingExamples::slot(ExerciseType::Concept, position: 1), attempt: 5);

        Queue::assertNotPushed(GenerateLessonExerciseJob::class);
        $this->assertStringContainsString('Exercício 1', $this->lesson->fresh()->preparation_error);
    }

    public function test_the_job_does_nothing_when_the_slot_already_has_a_ready_exercise(): void
    {
        TeachingExamples::exercise($this->lesson, ['position' => 1]);

        $this->runJob(TeachingExamples::slot(ExerciseType::Concept, position: 1));

        $this->assertSame([], $this->llmClient->receivedRequests());
    }

    public function test_the_job_does_nothing_when_the_lesson_moved_to_another_round(): void
    {
        $this->lesson->update(['round' => 2]);

        $this->runJob(TeachingExamples::slot(ExerciseType::Concept, position: 1));

        $this->assertSame([], $this->llmClient->receivedRequests());
    }

    public function test_a_reading_slot_reuses_a_ready_reading_exercise(): void
    {
        $readingExercise = ReadingExamples::storedExercise();

        $this->runJob(TeachingExamples::slot(ExerciseType::Reading, position: 1));

        $exercise = Exercise::query()->sole();
        $this->assertSame(ExerciseType::Reading, $exercise->type);
        $this->assertTrue($exercise->readingExercise->is($readingExercise));
        $this->assertSame($readingExercise->question, $exercise->statement);
    }

    public function test_a_reading_slot_never_reuses_a_reading_exercise_of_another_lesson(): void
    {
        $readingExercise = ReadingExamples::storedExercise();
        TeachingExamples::exercise(TeachingExamples::lesson(TeachingExamples::failedReview()), ['type' => ExerciseType::Reading, 'reading_exercise_id' => $readingExercise->id]);

        $this->llmClient->queueJsonResponse(['code' => '']);
        $this->llmClient->queueJsonResponse(['code' => '']);
        $this->runJob(TeachingExamples::slot(ExerciseType::Reading, position: 1));

        $this->assertSame(0, $this->lesson->exercises()->count());
    }

    public function test_the_lesson_page_shows_how_many_exercises_are_ready(): void
    {
        $this->lesson->update(['explanation' => ['Explicado.'], 'explained_round' => 1]);
        TeachingExamples::exercise($this->lesson, ['position' => 1]);
        TeachingExamples::exercise($this->lesson, ['position' => 2]);

        $this->get(route('lessons.show', $this->lesson))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('preparing', 'exercises')
            ->where('exercises.ready', 2)
            ->where('exercises.perRound', 5)
            ->etc());
    }

    private function generatesConceptThatChecksOut(): void
    {
        $this->llmClient->queueJsonResponse(TeachingExamples::generatorPayload(ExerciseType::Concept));
        $this->llmClient->queueJsonResponse(TeachingExamples::validatorApproval());
    }

    private function runJob(ExerciseSlot $slot, int $attempt = 1): void
    {
        $this->app->call([new GenerateLessonExerciseJob($this->lesson->id, 1, $slot, $attempt), 'handle']);
    }
}
