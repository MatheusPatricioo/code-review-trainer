<?php

declare(strict_types=1);

namespace Tests\Feature\Teaching;

use App\Contracts\CodeRunner;
use App\Enums\ExerciseFormat;
use App\Enums\ExerciseType;
use App\Jobs\EvaluateExerciseAnswerJob;
use App\Models\Exercise;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Fakes\FakeCodeRunner;
use Tests\Support\TeachingExamples;
use Tests\TestCase;

/**
 * Feature 12: the skeleton format. The editor opens with the signatures and the structure; I write the bodies.
 */
class SkeletonExerciseTest extends TestCase
{
    use RefreshDatabase;

    private FakeCodeRunner $codeRunner;

    private Exercise $exercise;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->codeRunner = new FakeCodeRunner;
        $this->app->instance(CodeRunner::class, $this->codeRunner);
        // Dev 2 opens the skeleton.
        $lesson = TeachingExamples::lesson(TeachingExamples::failedReview(), ['level' => 'dev_2']);
        $this->exercise = TeachingExamples::exercise($lesson, [
            'starting_code' => TeachingExamples::BUGGY_CODE,
            'hidden_tests' => TeachingExamples::HIDDEN_TESTS,
            'solution' => TeachingExamples::FIXED_CODE,
            'parsons_blocks' => TeachingExamples::FIXED_CODE_BLOCKS,
            'parsons_distractors' => [['code' => '    if (in_array($orderId, $charges, true)) {', 'replaces' => 1]],
            'gap_lines' => [5],
            'skeleton_code' => TeachingExamples::FIXED_CODE_SKELETON,
        ]);
    }

    public function test_dev_2_opens_the_exercise_as_a_skeleton_with_one_instruction(): void
    {
        $this->get("/exercises/{$this->exercise->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('exercise.format.value', 'skeleton')
            ->where('exercise.format.instruction', 'Escreva o corpo. A assinatura e a estrutura já estão prontas.'));

        $this->assertSame(ExerciseFormat::Skeleton, $this->exercise->refresh()->format);
    }

    public function test_the_editor_opens_with_the_skeleton(): void
    {
        $this->get("/exercises/{$this->exercise->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('exercise.draft', TeachingExamples::FIXED_CODE_SKELETON)
            ->where('exercise.gaps', null)
            ->where('exercise.parsons', null));
    }

    public function test_a_test_to_write_also_opens_with_its_skeleton(): void
    {
        $this->exercise->update(['type' => ExerciseType::WriteTest, 'fixed_code' => TeachingExamples::FIXED_CODE, 'skeleton_code' => TeachingExamples::HIDDEN_TESTS_SKELETON]);

        $this->get("/exercises/{$this->exercise->id}")->assertInertia(fn (AssertableInertia $page) => $page->where('exercise.draft', TeachingExamples::HIDDEN_TESTS_SKELETON));
    }

    public function test_the_buggy_code_is_shown_to_consult(): void
    {
        $this->get("/exercises/{$this->exercise->id}")->assertInertia(fn (AssertableInertia $page) => $page->where('exercise.buggyCode', TeachingExamples::BUGGY_CODE));
    }

    public function test_what_i_write_goes_to_the_usual_check(): void
    {
        $this->get("/exercises/{$this->exercise->id}");
        $this->codeRunner->queueOutput('No syntax errors detected');
        $this->codeRunner->queueOutput('OK (1 test, 1 assertion)');

        $this->post("/exercises/{$this->exercise->id}/answer", ['answer' => TeachingExamples::FIXED_CODE]);

        // The request trims the text, as for every answer.
        $this->assertSame(trim(TeachingExamples::FIXED_CODE), $this->exercise->refresh()->answer);
        Queue::assertPushed(EvaluateExerciseAnswerJob::class);
    }

    public function test_dev_3_writes_everything_in_the_free_editor(): void
    {
        $this->exercise->lesson->update(['level' => 'dev_3']);

        $this->get("/exercises/{$this->exercise->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('exercise.format.value', 'free')
            ->where('exercise.draft', TeachingExamples::BUGGY_CODE));
    }
}
