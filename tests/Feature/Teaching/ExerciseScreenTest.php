<?php

declare(strict_types=1);

namespace Tests\Feature\Teaching;

use App\Contracts\CodeRunner;
use App\Enums\ExerciseType;
use App\Models\Exercise;
use App\Models\Lesson;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Fakes\FakeCodeRunner;
use Tests\Support\TeachingExamples;
use Tests\TestCase;

class ExerciseScreenTest extends TestCase
{
    use RefreshDatabase;

    private const string MY_FIX = "<?php\n\nfunction chargeOnce(array \$charges, string \$orderId): array { return array_values(array_unique([...\$charges, \$orderId])); }";

    private FakeCodeRunner $codeRunner;

    private Lesson $lesson;

    private Exercise $exercise;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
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

    public function test_the_lesson_page_leads_to_the_current_exercise(): void
    {
        $this->get(route('lessons.show', $this->lesson))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('exercises.current', ['position' => 1, 'url' => route('exercises.show', $this->exercise)])
            ->where('exercises.perRound', 5)
            ->etc());
    }

    public function test_the_exercise_page_opens_the_starting_code_in_the_editor(): void
    {
        $this->get(route('exercises.show', $this->exercise))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Teaching/Exercise')
            ->where('exercise.statement', 'Torne o job idempotente.')
            ->where('exercise.draft', TeachingExamples::BUGGY_CODE)
            ->where('exercise.kind', 'code')
            ->etc());
    }

    public function test_the_exercise_page_never_shows_the_hidden_tests_or_the_solution(): void
    {
        $this->get(route('exercises.show', $this->exercise))
            ->assertDontSee('ChargeOnceTest')
            ->assertDontSee('in_array($orderId, $charges, true)', escape: false)
            ->assertInertia(fn (AssertableInertia $page) => $page->where('solution', null)->etc());
    }

    public function test_a_concept_question_is_answered_in_a_text_box_without_a_check(): void
    {
        $concept = TeachingExamples::exercise($this->lesson, ['position' => 2, 'type' => ExerciseType::Concept, 'starting_code' => null, 'hidden_tests' => null]);
        $this->exercise->update(['is_correct' => true, 'attempts' => 1]);

        $this->get(route('exercises.show', $concept))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('exercise.kind', 'text')
            ->etc());
    }

    public function test_a_later_exercise_waits_for_the_current_one(): void
    {
        $second = TeachingExamples::exercise($this->lesson, ['position' => 2]);

        $this->get(route('exercises.show', $second))->assertRedirect(route('lessons.show', $this->lesson));
    }

    public function test_running_the_check_lints_and_runs_the_hidden_tests_with_my_code(): void
    {
        $this->codeRunner->queueOutput('No syntax errors detected');
        $this->codeRunner->queueOutput('OK (1 test, 1 assertion)');

        $this->post(route('exercises.check', $this->exercise), ['answer' => self::MY_FIX]);

        $this->assertSame([self::MY_FIX, self::MY_FIX."\n".TeachingExamples::HIDDEN_TESTS], $this->codeRunner->receivedPrograms());
    }

    public function test_the_check_shows_that_the_hidden_tests_passed(): void
    {
        $this->codeRunner->queueOutput('No syntax errors detected');
        $this->codeRunner->queueOutput('OK (1 test, 1 assertion)');

        $this->post(route('exercises.check', $this->exercise), ['answer' => self::MY_FIX])
            ->assertRedirect(route('exercises.show', $this->exercise));

        $this->get(route('exercises.show', $this->exercise))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('checkResult.passed', true)
            ->where('checkResult.message', 'Testes ocultos: passaram.')
            ->etc());
    }

    public function test_the_check_shows_why_the_hidden_tests_failed(): void
    {
        $this->codeRunner->queueOutput('No syntax errors detected');
        $this->codeRunner->queueError("FAILURES!\nFailed asserting that two arrays are identical.", 1);

        $this->post(route('exercises.check', $this->exercise), ['answer' => TeachingExamples::BUGGY_CODE]);

        $this->get(route('exercises.show', $this->exercise))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('checkResult.message', 'Testes ocultos: falharam.')
            ->where('checkResult.output', fn (string $output): bool => str_contains($output, 'Failed asserting that two arrays are identical.'))
            ->etc());
    }

    public function test_a_syntax_error_stops_the_check_before_the_tests(): void
    {
        $this->codeRunner->queueError('PHP Parse error: syntax error, unexpected end of file', 255);

        $this->post(route('exercises.check', $this->exercise), ['answer' => '<?php function (']);

        $this->assertCount(1, $this->codeRunner->receivedPrograms());
        $this->get(route('exercises.show', $this->exercise))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('checkResult.syntaxOk', false)
            ->etc());
    }

    public function test_the_check_keeps_my_code_in_the_editor(): void
    {
        $this->codeRunner->queueOutput('No syntax errors detected');
        $this->codeRunner->queueOutput('OK (1 test, 1 assertion)');

        $this->post(route('exercises.check', $this->exercise), ['answer' => self::MY_FIX]);

        $this->get(route('exercises.show', $this->exercise))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('exercise.draft', self::MY_FIX)
            ->etc());
    }

    public function test_the_check_does_not_count_as_an_attempt(): void
    {
        $this->codeRunner->queueOutput('No syntax errors detected');
        $this->codeRunner->queueOutput('OK (1 test, 1 assertion)');

        $this->post(route('exercises.check', $this->exercise), ['answer' => self::MY_FIX]);

        $this->assertSame(0, $this->exercise->fresh()->attempts);
    }

    public function test_checking_my_test_runs_it_against_the_buggy_and_the_fixed_code(): void
    {
        $writeTest = TeachingExamples::exercise($this->lesson, [
            'position' => 2,
            'type' => ExerciseType::WriteTest,
            'starting_code' => TeachingExamples::BUGGY_CODE,
            'fixed_code' => TeachingExamples::FIXED_CODE,
            'hidden_tests' => null,
            'solution' => TeachingExamples::HIDDEN_TESTS,
        ]);
        $this->exercise->update(['is_correct' => true, 'attempts' => 1]);
        $this->codeRunner->queueOutput('No syntax errors detected');
        $this->codeRunner->queueError('FAILURES!', 1);
        $this->codeRunner->queueOutput('OK (1 test, 1 assertion)');

        $myTest = trim(TeachingExamples::HIDDEN_TESTS);
        $this->post(route('exercises.check', $writeTest), ['answer' => $myTest]);

        $this->assertSame(
            [$myTest, TeachingExamples::BUGGY_CODE."\n".$myTest, TeachingExamples::FIXED_CODE."\n".$myTest],
            $this->codeRunner->receivedPrograms(),
        );
        $this->get(route('exercises.show', $writeTest))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('checkResult.message', 'Seu teste: falha com o código com bug e passa com o corrigido.')
            ->etc());
    }

    public function test_a_test_that_passes_with_the_buggy_code_does_not_catch_the_bug(): void
    {
        $writeTest = TeachingExamples::exercise($this->lesson, [
            'position' => 2,
            'type' => ExerciseType::WriteTest,
            'starting_code' => TeachingExamples::BUGGY_CODE,
            'fixed_code' => TeachingExamples::FIXED_CODE,
            'hidden_tests' => null,
            'solution' => TeachingExamples::HIDDEN_TESTS,
        ]);
        $this->exercise->update(['is_correct' => true, 'attempts' => 1]);
        $this->codeRunner->queueOutput('No syntax errors detected');
        $this->codeRunner->queueOutput('OK (1 test, 1 assertion)');
        $this->codeRunner->queueOutput('OK (1 test, 1 assertion)');

        $this->post(route('exercises.check', $writeTest), ['answer' => TeachingExamples::HIDDEN_TESTS]);

        $this->get(route('exercises.show', $writeTest))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('checkResult.message', 'Seu teste passa com o código com bug: ele não pega o problema.')
            ->etc());
    }
}
