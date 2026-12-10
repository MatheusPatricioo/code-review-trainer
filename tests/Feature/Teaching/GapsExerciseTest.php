<?php

declare(strict_types=1);

namespace Tests\Feature\Teaching;

use App\Contracts\CodeRunner;
use App\Enums\ExerciseFormat;
use App\Jobs\EvaluateExerciseAnswerJob;
use App\Models\Exercise;
use App\Services\Profile\XpCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Fakes\FakeCodeRunner;
use Tests\Support\TeachingExamples;
use Tests\TestCase;

/**
 * Feature 12: the gaps format. My lines fill the solution, which then goes through the usual check.
 */
class GapsExerciseTest extends TestCase
{
    use RefreshDatabase;

    private const string FILLED = "<?php\n\nfunction chargeOnce(array \$charges, string \$orderId): array\n{\n    if (! in_array(\$orderId, \$charges, true)) {\n        \$charges[] = \$orderId;\n    }\n\n    return \$charges;\n}\n";

    private FakeCodeRunner $codeRunner;

    private Exercise $exercise;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->codeRunner = new FakeCodeRunner;
        $this->app->instance(CodeRunner::class, $this->codeRunner);
        // Dev 1 opens gaps.
        $this->exercise = TeachingExamples::exercise(TeachingExamples::lesson(TeachingExamples::failedReview()), [
            'starting_code' => TeachingExamples::BUGGY_CODE,
            'hidden_tests' => TeachingExamples::HIDDEN_TESTS,
            'solution' => TeachingExamples::FIXED_CODE,
            'parsons_blocks' => TeachingExamples::FIXED_CODE_BLOCKS,
            'parsons_distractors' => [['code' => '    if (in_array($orderId, $charges, true)) {', 'replaces' => 1]],
            'gap_lines' => [5],
        ]);
    }

    public function test_dev_1_opens_the_exercise_as_gaps_with_one_instruction(): void
    {
        $this->get("/exercises/{$this->exercise->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('exercise.format.value', 'gaps')
            ->where('exercise.format.instruction', 'Escreva a linha que falta.'));

        $this->assertSame(ExerciseFormat::Gaps, $this->exercise->refresh()->format);
    }

    public function test_the_page_gets_the_code_without_the_gap_line(): void
    {
        $this->get("/exercises/{$this->exercise->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('exercise.gaps.template.4', ['kind' => 'gap', 'index' => 0, 'indent' => '    '])
            ->where('exercise.gaps.written', [''])
            ->where('exercise.parsons', null));
    }

    public function test_the_hidden_line_never_reaches_the_page(): void
    {
        $this->get("/exercises/{$this->exercise->id}")->assertDontSee('in_array', false);
    }

    public function test_my_line_fills_the_gap_and_the_program_goes_to_the_usual_check(): void
    {
        $this->get("/exercises/{$this->exercise->id}");
        $this->codeRunner->queueOutput('No syntax errors detected');
        $this->codeRunner->queueOutput('OK (1 test, 1 assertion)');

        $this->post("/exercises/{$this->exercise->id}/answer", ['gaps' => ['if (! in_array($orderId, $charges, true)) {']]);

        $this->assertSame(self::FILLED, $this->exercise->refresh()->answer);
        $this->assertSame(self::FILLED."\n".TeachingExamples::HIDDEN_TESTS, $this->codeRunner->receivedPrograms()[1]);
        Queue::assertPushed(EvaluateExerciseAnswerJob::class);
    }

    public function test_a_wrong_line_is_a_wrong_attempt_with_three_attempts_as_usual(): void
    {
        $this->get("/exercises/{$this->exercise->id}");
        $this->codeRunner->queueOutput('No syntax errors detected');
        $this->codeRunner->queueError('FAILURES! Tests: 1, Failures: 1.', 1);

        $this->post("/exercises/{$this->exercise->id}/answer", ['gaps' => ['if (true) {']]);

        $this->exercise->refresh();
        $this->assertFalse($this->exercise->is_correct);
        $this->assertSame(2, $this->exercise->attemptsLeft());
    }

    public function test_my_line_stays_on_the_page_after_a_wrong_attempt(): void
    {
        $this->get("/exercises/{$this->exercise->id}");
        $this->codeRunner->queueOutput('No syntax errors detected');
        $this->codeRunner->queueError('FAILURES!', 1);
        $this->post("/exercises/{$this->exercise->id}/answer", ['gaps' => ['if (true) {']]);

        $this->get("/exercises/{$this->exercise->id}")->assertInertia(fn (AssertableInertia $page) => $page->where('exercise.gaps.written', ['if (true) {']));
    }

    public function test_the_check_button_also_fills_the_gaps(): void
    {
        $this->get("/exercises/{$this->exercise->id}");
        $this->codeRunner->queueOutput('No syntax errors detected');
        $this->codeRunner->queueOutput('OK (1 test, 1 assertion)');

        $this->post("/exercises/{$this->exercise->id}/check", ['gaps' => ['if (! in_array($orderId, $charges, true)) {']]);

        $this->assertSame(self::FILLED, $this->codeRunner->receivedPrograms()[0]);
        $this->assertSame(0, $this->exercise->refresh()->attempts);
    }

    public function test_an_empty_gap_is_not_sent(): void
    {
        $this->get("/exercises/{$this->exercise->id}");

        $this->post("/exercises/{$this->exercise->id}/answer", ['gaps' => ['']])->assertSessionHasErrors('gaps.0');

        $this->assertSame(0, $this->exercise->refresh()->attempts);
    }

    public function test_solving_with_gaps_gives_three_quarters_of_the_exercise_xp(): void
    {
        config(['xp.bonuses.exercise_solved' => 8]);

        $this->assertSame(6, $this->app->make(XpCalculator::class)->forExercise(true, ExerciseFormat::Gaps)->amount);
    }
}
