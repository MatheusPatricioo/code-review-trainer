<?php

declare(strict_types=1);

namespace Tests\Feature\Reading;

use App\Enums\ReadingAttemptStatus;
use App\Enums\ReadingExerciseStatus;
use App\Enums\ReadingExerciseType;
use App\Jobs\GenerateReadingExerciseJob;
use App\Models\ReadingAttempt;
use App\Models\ReadingExercise;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Support\ReadingExamples;
use Tests\TestCase;

class ReadingExercisePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_a_new_exercise_reuses_a_ready_one_of_the_current_stage(): void
    {
        $exercise = ReadingExamples::storedExercise();

        $this->post(route('reading.store'))->assertRedirect(route('reading.show', $exercise));

        Queue::assertNothingPushed();
    }

    public function test_without_a_ready_exercise_it_generates_one_for_the_current_stage_and_waits(): void
    {
        $this->post(route('reading.store'))->assertRedirect(route('reading.waiting'));

        Queue::assertPushed(GenerateReadingExerciseJob::class, fn (GenerateReadingExerciseJob $job): bool => $job->specification->stage === 1);
    }

    public function test_it_does_not_reuse_an_answered_exercise(): void
    {
        $this->answer(ReadingExamples::storedExercise());

        $this->post(route('reading.store'))->assertRedirect(route('reading.waiting'));
    }

    public function test_it_does_not_reuse_a_rejected_exercise(): void
    {
        ReadingExamples::storedExercise(['status' => ReadingExerciseStatus::Rejected]);

        $this->post(route('reading.store'))->assertRedirect(route('reading.waiting'));
    }

    public function test_it_does_not_reuse_an_exercise_of_another_stage(): void
    {
        ReadingExamples::storedExercise(['stage' => 2]);

        $this->post(route('reading.store'))->assertRedirect(route('reading.waiting'));
    }

    public function test_it_can_ask_for_one_type(): void
    {
        ReadingExamples::storedExercise();

        $this->post(route('reading.store'), ['type' => 'which_branch'])->assertRedirect(route('reading.waiting'));

        Queue::assertPushed(GenerateReadingExerciseJob::class, fn (GenerateReadingExerciseJob $job): bool => $job->specification->type === ReadingExerciseType::WhichBranch);
    }

    public function test_it_refuses_an_unknown_type(): void
    {
        $this->post(route('reading.store'), ['type' => 'guess_the_author'])->assertSessionHasErrors('type');
    }

    public function test_the_waiting_page_opens_the_exercise_once_it_is_ready(): void
    {
        $this->post(route('reading.store'));
        $exercise = ReadingExamples::storedExercise();

        $this->get(route('reading.waiting'))->assertRedirect(route('reading.show', $exercise));
    }

    public function test_the_waiting_page_keeps_waiting_while_nothing_is_ready(): void
    {
        $this->post(route('reading.store'));

        $this->get(route('reading.waiting'))->assertOk()->assertSee('Gerando um exercício');
    }

    public function test_the_waiting_page_gives_up_after_the_limit(): void
    {
        $this->post(route('reading.store'));
        $this->travel((int) config('reading.on_demand_wait_minutes') + 1)->minutes();

        $this->get(route('reading.waiting'))->assertRedirect(route('reading.index'))->assertSessionHas('error');
    }

    public function test_the_exercise_page_shows_the_code_and_the_question(): void
    {
        $exercise = ReadingExamples::storedExercise();

        $this->get(route('reading.show', $exercise))->assertOk()->assertSee('function sumAll')->assertSee('O que esta chamada retorna?');
    }

    public function test_the_exercise_page_never_shows_the_answer_before_i_answer(): void
    {
        $exercise = ReadingExamples::storedExercise();

        $this->get(route('reading.show', $exercise))->assertDontSee('SECRET_ANSWER_6')->assertDontSee('SECRET_TRACE_0');
    }

    private function answer(ReadingExercise $exercise): void
    {
        ReadingAttempt::query()->create([
            'reading_exercise_id' => $exercise->id,
            'answer' => '6',
            'is_correct' => true,
            'duration_seconds' => 30,
            'status' => ReadingAttemptStatus::Evaluated,
        ]);
    }
}
