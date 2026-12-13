<?php

declare(strict_types=1);

namespace Tests\Feature\Progress;

use App\Enums\ExerciseAnswerStatus;
use App\Enums\ExerciseFormat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\TeachingExamples;
use Tests\TestCase;

/**
 * Feature 12: the format and the result of each code exercise go into the evolution dashboard.
 */
class DashboardExerciseFormatsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_without_code_exercises_the_scaffolding_box_is_not_shown(): void
    {
        $this->get('/dashboard')->assertInertia(fn (AssertableInertia $page) => $page->where('exerciseFormats', null));
    }

    public function test_finished_exercises_show_by_format_and_over_time(): void
    {
        $lesson = TeachingExamples::lesson(TeachingExamples::failedReview());
        TeachingExamples::exercise($lesson, ['position' => 1, 'format' => ExerciseFormat::Blocks, 'is_correct' => true, 'attempts' => 1, 'answer_status' => ExerciseAnswerStatus::Evaluated]);
        TeachingExamples::exercise($lesson, ['position' => 2, 'format' => ExerciseFormat::Gaps, 'is_correct' => false, 'attempts' => 3, 'answer_status' => ExerciseAnswerStatus::Evaluated]);

        $this->get('/dashboard')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('exerciseFormats.byFormat.0', ['format' => 'blocks', 'label' => 'Blocos', 'count' => 1, 'rightRate' => 1])
            ->where('exerciseFormats.byFormat.1.rightRate', 0)
            ->where('exerciseFormats.timeline.1', ['index' => 2, 'level' => 2, 'label' => 'Lacunas', 'right' => false]));
    }

    public function test_an_exercise_still_going_on_is_left_out(): void
    {
        $lesson = TeachingExamples::lesson(TeachingExamples::failedReview());
        TeachingExamples::exercise($lesson, ['format' => ExerciseFormat::Gaps, 'is_correct' => false, 'attempts' => 1, 'answer_status' => ExerciseAnswerStatus::Evaluated]);

        $this->get('/dashboard')->assertInertia(fn (AssertableInertia $page) => $page->where('exerciseFormats', null));
    }
}
