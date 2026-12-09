<?php

declare(strict_types=1);

namespace Tests\Feature\Teaching;

use App\Contracts\CodeRunner;
use App\Contracts\LlmClient;
use App\Enums\ExerciseAnswerStatus;
use App\Enums\ExerciseType;
use App\Enums\LlmTask;
use App\Enums\XpSource;
use App\Jobs\EvaluateExerciseAnswerJob;
use App\Models\Exercise;
use App\Models\Lesson;
use App\Models\XpTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Fakes\FakeCodeRunner;
use Tests\Fakes\FakeLlmClient;
use Tests\Support\ReadingExamples;
use Tests\Support\TeachingExamples;
use Tests\TestCase;

class AnswerExerciseTest extends TestCase
{
    use RefreshDatabase;

    private const string MY_FIX = '<?php function chargeOnce(array $charges, string $orderId): array { return array_values(array_unique([...$charges, $orderId])); }';

    private FakeLlmClient $llmClient;

    private FakeCodeRunner $codeRunner;

    private Lesson $lesson;

    private Exercise $exercise;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->llmClient = new FakeLlmClient;
        $this->app->instance(LlmClient::class, $this->llmClient);
        $this->codeRunner = new FakeCodeRunner;
        $this->app->instance(CodeRunner::class, $this->codeRunner);

        $this->lesson = TeachingExamples::lesson(TeachingExamples::failedReview());
        TeachingExamples::mistakeSummary($this->lesson);
        $this->lesson->update(['explanation' => ['Explicado.'], 'explained_round' => 1]);
        $this->exercise = TeachingExamples::exercise($this->lesson, [
            'starting_code' => TeachingExamples::BUGGY_CODE,
            'hidden_tests' => TeachingExamples::HIDDEN_TESTS,
            'solution' => TeachingExamples::FIXED_CODE,
        ]);
    }

    public function test_a_failed_check_is_a_wrong_attempt_without_asking_the_llm(): void
    {
        $this->checkFails();

        $this->answer(TeachingExamples::BUGGY_CODE);

        $exercise = $this->exercise->fresh();
        $this->assertSame([1, false, ExerciseAnswerStatus::Evaluated], [$exercise->attempts, $exercise->is_correct, $exercise->answer_status]);
        $this->assertStringContainsString('Testes ocultos: falharam.', $exercise->feedback);
        $this->assertSame([], $this->llmClient->receivedRequests());
    }

    public function test_the_attempt_keeps_my_answer_and_the_check_result(): void
    {
        $this->checkFails();

        $this->answer(TeachingExamples::BUGGY_CODE);

        $exercise = $this->exercise->fresh();
        $this->assertSame(trim(TeachingExamples::BUGGY_CODE), $exercise->answer);
        $this->assertFalse($exercise->check_result['tests_passed']);
    }

    public function test_a_passed_check_goes_to_the_correction_in_the_queue(): void
    {
        $this->checkPasses();

        $this->answer(self::MY_FIX);

        $this->assertSame(ExerciseAnswerStatus::Evaluating, $this->exercise->fresh()->answer_status);
        Queue::assertPushed(EvaluateExerciseAnswerJob::class);
    }

    public function test_the_correction_asks_the_correct_exercise_task_with_my_answer_and_the_solution(): void
    {
        $this->answeredAndWaitingForCorrection();
        $this->llmClient->queueJsonResponse(TeachingExamples::correction());

        $this->correct();

        $request = $this->llmClient->receivedRequests()[0];
        $this->assertSame(LlmTask::CorrectExercise, $request->task);
        $this->assertStringContainsString('array_unique', $request->userPrompt);
        $this->assertStringContainsString('in_array($orderId, $charges, true)', $request->userPrompt);
    }

    public function test_an_answer_that_solves_without_creating_another_problem_is_right(): void
    {
        $this->answeredAndWaitingForCorrection();
        $this->llmClient->queueJsonResponse(TeachingExamples::correction());

        $this->correct();

        $exercise = $this->exercise->fresh();
        $this->assertTrue($exercise->is_correct);
        $this->assertSame(ExerciseAnswerStatus::Evaluated, $exercise->answer_status);
        $this->assertSame('Resolve: um retry não cobra de novo.', $exercise->feedback);
    }

    public function test_a_right_answer_gives_the_exercise_xp(): void
    {
        $this->answeredAndWaitingForCorrection();
        $this->llmClient->queueJsonResponse(TeachingExamples::correction());

        $this->correct();

        $this->assertSame([XpSource::Exercise, $this->exercise->id], [XpTransaction::query()->sole()->source, XpTransaction::query()->sole()->source_id]);
    }

    public function test_a_wrong_answer_gives_no_xp(): void
    {
        $this->answeredAndWaitingForCorrection();
        $this->llmClient->queueJsonResponse([...TeachingExamples::correction(), 'solves_problem' => false]);

        $this->correct();

        $this->assertSame(0, XpTransaction::query()->where('source', XpSource::Exercise)->count());
    }

    public function test_an_answer_that_creates_another_problem_is_wrong(): void
    {
        $this->answeredAndWaitingForCorrection();
        $this->llmClient->queueJsonResponse([...TeachingExamples::correction(), 'creates_new_problem' => true]);

        $this->correct();

        $this->assertFalse($this->exercise->fresh()->is_correct);
    }

    public function test_an_answer_that_does_not_solve_the_problem_is_wrong(): void
    {
        $this->answeredAndWaitingForCorrection();
        $this->llmClient->queueJsonResponse([...TeachingExamples::correction(), 'solves_problem' => false]);

        $this->correct();

        $this->assertFalse($this->exercise->fresh()->is_correct);
    }

    public function test_code_that_is_not_clean_still_counts_as_right_with_the_feedback(): void
    {
        $this->answeredAndWaitingForCorrection();
        $this->llmClient->queueJsonResponse([...TeachingExamples::correction(), 'is_clean' => false, 'feedback' => 'Resolve, mas o nome confunde.']);

        $this->correct();

        $exercise = $this->exercise->fresh();
        $this->assertTrue($exercise->is_correct);
        $this->assertSame('Resolve, mas o nome confunde.', $exercise->feedback);
    }

    public function test_a_concept_answer_goes_straight_to_the_correction(): void
    {
        $concept = $this->conceptExercise();

        $this->post(route('exercises.answer', $concept), ['answer' => 'A fila pode repetir o job.']);

        $this->assertSame([], $this->codeRunner->receivedPrograms());
        $this->assertSame(ExerciseAnswerStatus::Evaluating, $concept->fresh()->answer_status);
    }

    public function test_a_concept_answer_is_right_when_the_correction_says_so(): void
    {
        $concept = $this->conceptExercise();
        $this->post(route('exercises.answer', $concept), ['answer' => 'A fila pode repetir o job.']);
        $this->llmClient->queueJsonResponse(TeachingExamples::correction());

        $this->app->call([new EvaluateExerciseAnswerJob($concept->id), 'handle']);

        $this->assertTrue($concept->fresh()->is_correct);
    }

    public function test_an_invalid_correction_twice_offers_to_correct_again(): void
    {
        $this->answeredAndWaitingForCorrection();
        $this->llmClient->queueJsonResponse(['feedback' => '']);
        $this->llmClient->queueJsonResponse(['feedback' => '']);

        $this->correct();

        $this->assertSame(ExerciseAnswerStatus::EvaluationFailed, $this->exercise->fresh()->answer_status);
        $this->get(route('exercises.show', $this->exercise))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('exercise.answerStatus', 'evaluation_failed')
            ->where('urls.evaluateAgain', route('exercises.evaluate-again', $this->exercise))
            ->etc());
    }

    public function test_correcting_again_goes_back_to_the_queue(): void
    {
        $this->answeredAndWaitingForCorrection();
        $this->exercise->update(['answer_status' => ExerciseAnswerStatus::EvaluationFailed]);

        $this->post(route('exercises.evaluate-again', $this->exercise))->assertRedirect(route('exercises.show', $this->exercise));

        $this->assertSame(ExerciseAnswerStatus::Evaluating, $this->exercise->fresh()->answer_status);
        Queue::assertPushed(EvaluateExerciseAnswerJob::class, 2);
    }

    public function test_the_page_waits_while_the_answer_is_corrected(): void
    {
        $this->answeredAndWaitingForCorrection();

        $this->get(route('exercises.show', $this->exercise))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('exercise.answerStatus', 'evaluating')
            ->etc());
    }

    public function test_after_a_wrong_attempt_i_can_try_again_with_my_last_answer(): void
    {
        $this->checkFails();
        $this->answer(TeachingExamples::BUGGY_CODE);

        $this->get(route('exercises.show', $this->exercise))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('exercise.isCorrect', false)
            ->where('exercise.attemptsLeft', 2)
            ->where('exercise.over', false)
            ->where('exercise.draft', trim(TeachingExamples::BUGGY_CODE))
            ->etc());
    }

    public function test_after_the_last_wrong_attempt_the_solution_is_shown(): void
    {
        $this->exercise->update(['attempts' => 2, 'is_correct' => false, 'answer_status' => ExerciseAnswerStatus::Evaluated]);
        $this->checkFails();

        $this->answer(TeachingExamples::BUGGY_CODE);

        $this->get(route('exercises.show', $this->exercise))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('exercise.over', true)
            ->where('solution.code', TeachingExamples::FIXED_CODE)
            ->etc());
    }

    public function test_an_exercise_that_is_over_ignores_another_answer(): void
    {
        $this->exercise->update(['attempts' => 1, 'is_correct' => true, 'answer_status' => ExerciseAnswerStatus::Evaluated]);

        $this->answer(self::MY_FIX);

        $this->assertSame(1, $this->exercise->fresh()->attempts);
    }

    public function test_an_answer_being_corrected_ignores_another_answer(): void
    {
        $this->answeredAndWaitingForCorrection();

        $this->answer(self::MY_FIX);

        $this->assertSame(1, $this->exercise->fresh()->attempts);
    }

    public function test_a_right_answer_leads_to_the_next_exercise(): void
    {
        $second = TeachingExamples::exercise($this->lesson, ['position' => 2]);
        $this->exercise->update(['attempts' => 1, 'is_correct' => true, 'answer_status' => ExerciseAnswerStatus::Evaluated, 'feedback' => 'Boa.']);

        $this->get(route('exercises.show', $this->exercise))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('exercise.isCorrect', true)
            ->has('solution')
            ->etc());
        $this->get(route('lessons.show', $this->lesson))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('exercises.current.url', route('exercises.show', $second))
            ->etc());
    }

    public function test_a_reading_exercise_is_answered_once_by_the_reading_mode_as_a_warm_up(): void
    {
        $readingExercise = ReadingExamples::storedExercise(['expected_answer' => '6', 'expected_json' => '6']);
        $reading = TeachingExamples::exercise($this->lesson, [
            'position' => 2, 'type' => ExerciseType::Reading, 'reading_exercise_id' => $readingExercise->id,
            'starting_code' => null, 'hidden_tests' => null, 'solution' => null,
        ]);
        $this->exercise->update(['attempts' => 1, 'is_correct' => true, 'answer_status' => ExerciseAnswerStatus::Evaluated]);

        $this->post(route('exercises.answer', $reading), ['answer' => '6']);

        $reading = $reading->fresh();
        $this->assertSame([1, true, true], [$reading->attempts, $reading->is_correct, $reading->isOver()]);
        $this->assertTrue($readingExercise->attempt()->sole()->is_warm_up);
    }

    public function test_a_right_reading_exercise_gives_the_exercise_xp(): void
    {
        $readingExercise = ReadingExamples::storedExercise(['expected_answer' => '6', 'expected_json' => '6']);
        $reading = TeachingExamples::exercise($this->lesson, [
            'position' => 2, 'type' => ExerciseType::Reading, 'reading_exercise_id' => $readingExercise->id,
            'starting_code' => null, 'hidden_tests' => null, 'solution' => null,
        ]);

        $this->post(route('exercises.answer', $reading), ['answer' => '6']);

        $this->assertSame($reading->id, XpTransaction::query()->where('source', XpSource::Exercise)->sole()->source_id);
    }

    private function checkFails(): void
    {
        $this->codeRunner->queueOutput('No syntax errors detected');
        $this->codeRunner->queueError("FAILURES!\nFailed asserting that two arrays are identical.", 1);
    }

    private function checkPasses(): void
    {
        $this->codeRunner->queueOutput('No syntax errors detected');
        $this->codeRunner->queueOutput('OK (1 test, 1 assertion)');
    }

    private function answeredAndWaitingForCorrection(): void
    {
        $this->checkPasses();
        $this->answer(self::MY_FIX);
    }

    private function answer(string $code): void
    {
        $this->post(route('exercises.answer', $this->exercise), ['answer' => $code]);
    }

    private function correct(): void
    {
        $this->app->call([new EvaluateExerciseAnswerJob($this->exercise->id), 'handle']);
    }

    private function conceptExercise(): Exercise
    {
        $this->exercise->update(['attempts' => 1, 'is_correct' => true, 'answer_status' => ExerciseAnswerStatus::Evaluated]);

        return TeachingExamples::exercise($this->lesson, [
            'position' => 2, 'type' => ExerciseType::Concept, 'starting_code' => null, 'hidden_tests' => null,
            'solution' => 'Porque a fila pode rodar o job mais de uma vez.',
        ]);
    }
}
