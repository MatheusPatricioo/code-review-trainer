<?php

declare(strict_types=1);

namespace Tests\Feature\Reading;

use App\Enums\ReadingAttemptStatus;
use App\Enums\ReadingExerciseType;
use App\Models\ReadingAttempt;
use App\Models\ReadingLevelPassage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\ReadingExamples;
use Tests\TestCase;

class PassToDev1Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['reading.promotion' => [
            'recent_window' => 3,
            'min_recent_accuracy' => 0.6,
            'min_construct_accuracy' => 0.7,
            'min_attempts_per_construct' => 10,
            'explanation_window' => 1,
            'min_explanation_score' => 7.0,
        ]]);
    }

    public function test_the_button_is_locked_while_the_criteria_are_not_met(): void
    {
        $this->get(route('reading.index'))->assertSee('Ir para o Dev 1')->assertSee('disabled', escape: false);
    }

    public function test_passing_is_refused_while_the_criteria_are_not_met(): void
    {
        $this->post(route('reading.pass'))->assertRedirect(route('reading.index'))->assertSessionHas('error');

        $this->assertSame(0, ReadingLevelPassage::query()->count());
    }

    public function test_passing_is_recorded_with_the_numbers_of_the_criteria(): void
    {
        $this->meetTheCriteria();

        $this->post(route('reading.pass'))->assertRedirect(route('pull-requests.index'));

        $passage = ReadingLevelPassage::query()->sole();
        $this->assertSame(1.0, $passage->recent_accuracy);
        $this->assertSame(8.0, $passage->explanation_average);
        $this->assertSame(4, $passage->attempts_count);
        $this->assertEquals(['loops_and_arrays' => 1.0], $passage->construct_accuracies);
    }

    public function test_warm_up_attempts_do_not_count_for_the_criteria(): void
    {
        $this->attempt(ReadingExerciseType::PredictOutput, isCorrect: true, isWarmUp: true);
        $this->attempt(ReadingExerciseType::PredictOutput, isCorrect: true, isWarmUp: true);
        $this->attempt(ReadingExerciseType::PredictOutput, isCorrect: true, isWarmUp: true);
        $this->attempt(ReadingExerciseType::ExplainFunction, isCorrect: true, score: 8.0);

        $this->post(route('reading.pass'))->assertSessionHas('error');
    }

    public function test_passing_twice_keeps_one_record(): void
    {
        $this->meetTheCriteria();
        $this->post(route('reading.pass'));

        $this->post(route('reading.pass'));

        $this->assertSame(1, ReadingLevelPassage::query()->count());
    }

    public function test_after_passing_the_reading_page_says_so(): void
    {
        $this->meetTheCriteria();
        $this->post(route('reading.pass'));

        $this->get(route('reading.index'))->assertSee('Você passou para o Dev 1');
    }

    public function test_the_home_page_points_to_reading_before_passing(): void
    {
        $this->get(route('home'))->assertSee('Novo exercício de leitura');
    }

    public function test_the_home_page_points_to_pull_requests_after_passing(): void
    {
        $this->meetTheCriteria();
        $this->post(route('reading.pass'));

        $this->get(route('home'))->assertSee('Novo PR')->assertSee('Aquecer');
    }

    private function meetTheCriteria(): void
    {
        $this->attempt(ReadingExerciseType::PredictOutput, isCorrect: true);
        $this->attempt(ReadingExerciseType::PredictOutput, isCorrect: true);
        $this->attempt(ReadingExerciseType::PredictOutput, isCorrect: true);
        $this->attempt(ReadingExerciseType::ExplainFunction, isCorrect: true, score: 8.0);
    }

    private function attempt(ReadingExerciseType $type, bool $isCorrect, ?float $score = null, bool $isWarmUp = false): void
    {
        $exercise = ReadingExamples::storedExercise(['type' => $type]);

        ReadingAttempt::query()->create([
            'reading_exercise_id' => $exercise->id,
            'answer' => 'answer',
            'is_correct' => $isCorrect,
            'score' => $score,
            'duration_seconds' => 30,
            'is_warm_up' => $isWarmUp,
            'status' => ReadingAttemptStatus::Evaluated,
        ]);
    }
}
