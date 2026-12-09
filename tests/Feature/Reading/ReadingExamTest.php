<?php

declare(strict_types=1);

namespace Tests\Feature\Reading;

use App\Enums\LevelExamStatus;
use App\Enums\ReadingAttemptStatus;
use App\Enums\ReadingExerciseType;
use App\Enums\SnapshotOrigin;
use App\Jobs\GenerateReadingExerciseJob;
use App\Models\ReadingAttempt;
use App\Models\ReadingExamAttempt;
use App\Models\ReadingExercise;
use App\Models\ReadingLevelPassage;
use App\Models\SkillProfileSnapshot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\ReadingExamples;
use Tests\TestCase;

class ReadingExamTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        config([
            'reading.exam' => ['core_size' => 2, 'adaptive_size' => 1, 'min_total_accuracy' => 0.85, 'min_adaptive_accuracy' => 0.7],
            'reading.reinforcement' => ['window' => 2, 'min_correct' => 2],
            'reading.promotion' => [
                'recent_window' => 3, 'min_recent_accuracy' => 0.6, 'min_construct_accuracy' => 0.7,
                'min_attempts_per_construct' => 10, 'explanation_window' => 1, 'min_explanation_score' => 7.0,
            ],
        ]);
    }

    public function test_the_provisional_button_is_gone(): void
    {
        $this->get(route('reading.index'))->assertDontSee('Ir para o Dev 1');
    }

    public function test_before_the_criteria_the_reading_exam_can_be_requested_early(): void
    {
        $this->get(route('reading.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Reading/Index')
            ->where('exam.state', 'early')
            ->where('exam.startUrl', route('reading.exams.store'))
            ->etc());
    }

    public function test_the_criteria_of_section_4_0_unlock_the_reading_exam(): void
    {
        $this->meetTheCriteria();

        $this->get(route('reading.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('exam.state', 'unlocked')
            ->etc());
    }

    public function test_the_reading_exam_always_has_the_same_size_on_unlocked_constructs(): void
    {
        $this->post(route('reading.exams.store'));

        $attempt = ReadingExamAttempt::query()->sole();
        $this->assertSame([3, ['conditionals']], [$attempt->items()->count(), $attempt->items()->pluck('construct')->unique()->values()->all()]);
    }

    public function test_an_exam_asked_before_the_criteria_is_early(): void
    {
        $this->post(route('reading.exams.store'));

        $this->assertTrue(ReadingExamAttempt::query()->sole()->early);
    }

    public function test_a_ready_exercise_of_the_construct_goes_into_the_exam(): void
    {
        $exercise = $this->readyExercise();

        $this->post(route('reading.exams.store'));

        $this->assertSame([$exercise->id], ReadingExamAttempt::query()->sole()->items()->whereNotNull('reading_exercise_id')->pluck('reading_exercise_id')->all());
    }

    public function test_a_missing_exercise_is_generated_for_the_item(): void
    {
        $this->post(route('reading.exams.store'));

        Queue::assertPushed(GenerateReadingExerciseJob::class, fn (GenerateReadingExerciseJob $job): bool => $job->specification->construct === 'conditionals'
            && $job->specification->type->isAnsweredByExecution());
    }

    public function test_the_usual_reading_training_does_not_take_an_exercise_of_the_exam(): void
    {
        $this->readyExercise();
        $this->post(route('reading.exams.store'));

        $this->post(route('reading.store'))->assertRedirect(route('reading.waiting'));
    }

    public function test_the_exercise_page_of_an_exam_exercise_goes_back_to_the_exam(): void
    {
        $this->readyExercise();
        $this->post(route('reading.exams.store'));
        $attempt = ReadingExamAttempt::query()->sole();

        $this->get(route('reading.show', $attempt->items()->whereNotNull('reading_exercise_id')->sole()->reading_exercise_id))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('examUrl', route('reading.exams.show', $attempt))
                ->etc());
    }

    public function test_the_exam_page_shows_the_progress_and_opens_the_next_exercise(): void
    {
        $this->readyExercise();
        $this->post(route('reading.exams.store'));
        $attempt = ReadingExamAttempt::query()->sole();
        $exerciseId = $attempt->items()->whereNotNull('reading_exercise_id')->sole()->reading_exercise_id;

        $this->get(route('reading.exams.show', $attempt))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Reading/Exam')
            ->where('answered', 0)
            ->where('nextExerciseUrl', route('reading.show', $exerciseId))
            ->where('result', null)
            ->etc());
    }

    public function test_the_page_of_a_failed_exam_lists_the_failed_constructs(): void
    {
        $this->takeExam(rightAnswers: 2);

        $this->get(route('reading.exams.show', ReadingExamAttempt::query()->sole()))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('result.passed', false)
            ->where('result.failedConstructs', [config('reading.constructs.conditionals')])
            ->etc());
    }

    public function test_answering_every_exam_exercise_right_passes_to_dev_1(): void
    {
        $this->takeExam(rightAnswers: 3);

        $this->assertSame([LevelExamStatus::Passed, 1], [ReadingExamAttempt::query()->sole()->status, ReadingLevelPassage::query()->count()]);
    }

    public function test_the_graded_reading_exam_saves_a_level_exam_snapshot(): void
    {
        $this->takeExam(rightAnswers: 3);

        $this->assertSame(1, SkillProfileSnapshot::query()->where('origin', SnapshotOrigin::LevelExam)->count());
    }

    public function test_after_passing_the_reading_page_and_the_home_page_point_to_pull_requests(): void
    {
        $this->takeExam(rightAnswers: 3);

        $this->get(route('reading.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('passedOn', fn (?string $date): bool => $date !== null)
            ->etc());
        $this->get(route('home'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('readingPassedOn', fn (?string $date): bool => $date !== null)
            ->etc());
    }

    public function test_exam_answers_do_not_count_for_the_stage_or_the_criteria(): void
    {
        $this->takeExam(rightAnswers: 3);

        $this->assertSame(3, ReadingAttempt::query()->where('is_warm_up', true)->count());
    }

    public function test_a_wrong_answer_fails_the_exam_and_lists_the_construct(): void
    {
        $this->takeExam(rightAnswers: 2);

        $attempt = ReadingExamAttempt::query()->sole();
        $this->assertSame([LevelExamStatus::Failed, ['conditionals'], 0], [$attempt->status, $attempt->failed_constructs, ReadingLevelPassage::query()->count()]);
    }

    public function test_failing_locks_the_reading_exam(): void
    {
        $this->takeExam(rightAnswers: 2);

        $this->post(route('reading.exams.store'));

        $this->assertSame(1, ReadingExamAttempt::query()->count());
    }

    public function test_the_locked_exam_asks_for_the_reinforcement_on_the_failed_construct(): void
    {
        $this->takeExam(rightAnswers: 2);

        $this->get(route('reading.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('exam.state', 'locked')
            ->where('exam.reinforcements.0.construct', 'conditionals')
            ->etc());
    }

    public function test_the_reinforcement_asks_for_an_exercise_of_the_construct(): void
    {
        $this->takeExam(rightAnswers: 2);
        $exercise = $this->readyExercise(construct: 'conditionals');

        $this->post(route('reading.store'), ['construct' => 'conditionals'])->assertRedirect(route('reading.show', $exercise));
    }

    public function test_right_answers_on_the_failed_construct_unlock_the_exam_again(): void
    {
        $this->takeExam(rightAnswers: 2);

        $this->answer($this->readyExercise(), '6');
        $this->answer($this->readyExercise(), '6');
        $this->post(route('reading.exams.store'));

        $this->assertSame(2, ReadingExamAttempt::query()->count());
    }

    public function test_a_wrong_answer_in_the_reinforcement_keeps_the_exam_locked(): void
    {
        $this->takeExam(rightAnswers: 2);

        $this->answer($this->readyExercise(), '6');
        $this->answer($this->readyExercise(), '7');
        $this->post(route('reading.exams.store'));

        $this->assertSame(1, ReadingExamAttempt::query()->count());
    }

    private function takeExam(int $rightAnswers): void
    {
        $this->readyExercise();
        $this->readyExercise();
        $this->readyExercise();
        $this->post(route('reading.exams.store'));

        foreach (ReadingExamAttempt::query()->sole()->items()->with('exercise')->get() as $position => $item) {
            $this->answer($item->exercise, $position < $rightAnswers ? '6' : '7');
        }
    }

    private function answer(ReadingExercise $exercise, string $answer): void
    {
        $this->post(route('reading.answer', $exercise), ['answer' => $answer, 'duration_seconds' => 20]);
    }

    private function readyExercise(string $construct = 'conditionals'): ReadingExercise
    {
        return ReadingExamples::storedExercise(['construct' => $construct, 'stage' => 1]);
    }

    private function meetTheCriteria(): void
    {
        foreach ([ReadingExerciseType::PredictOutput, ReadingExerciseType::PredictOutput, ReadingExerciseType::PredictOutput, ReadingExerciseType::ExplainFunction] as $type) {
            ReadingAttempt::query()->create([
                'reading_exercise_id' => ReadingExamples::storedExercise(['type' => $type, 'stage' => 9])->id,
                'answer' => 'answer',
                'is_correct' => true,
                'score' => $type === ReadingExerciseType::ExplainFunction ? 8.0 : null,
                'duration_seconds' => 30,
                'is_warm_up' => false,
                'status' => ReadingAttemptStatus::Evaluated,
            ]);
        }
    }
}
