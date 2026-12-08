<?php

declare(strict_types=1);

namespace Tests\Feature\Teaching;

use App\Enums\ExerciseAnswerStatus;
use App\Enums\ExerciseStatus;
use App\Enums\ExerciseType;
use App\Enums\LessonStatus;
use App\Models\Lesson;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\TeachingExamples;
use Tests\TestCase;

class TeachingStorageTest extends TestCase
{
    use RefreshDatabase;

    private Review $review;

    private Lesson $lesson;

    protected function setUp(): void
    {
        parent::setUp();

        $this->review = TeachingExamples::failedReview();
        $this->lesson = TeachingExamples::lesson($this->review);
    }

    public function test_a_lesson_starts_in_progress_on_its_first_round(): void
    {
        $lesson = $this->lesson->fresh();

        $this->assertSame(LessonStatus::InProgress, $lesson->status);
        $this->assertSame(1, $lesson->round);
    }

    public function test_a_lesson_knows_the_review_it_came_from(): void
    {
        $this->assertTrue($this->lesson->originReview->is($this->review));
    }

    public function test_a_review_knows_its_lesson(): void
    {
        $this->assertTrue($this->review->lesson->is($this->lesson));
    }

    public function test_a_mistake_summary_keeps_its_lists(): void
    {
        $summary = TeachingExamples::mistakeSummary($this->lesson)->fresh();

        $this->assertSame(['Você aprovou um PR com SQL injection.'], $summary->what_went_wrong);
        $this->assertSame(['Um placeholder separa o dado do comando.'], $summary->what_to_know);
        $this->assertSame(['Variável concatenada dentro do SQL.'], $summary->how_to_recognize);
    }

    public function test_a_new_mistake_summary_is_not_overcome_nor_consolidated(): void
    {
        $summary = TeachingExamples::mistakeSummary($this->lesson)->fresh();

        $this->assertFalse($summary->overcome);
        $this->assertFalse($summary->consolidated);
    }

    public function test_a_mistake_summary_links_to_its_reviews(): void
    {
        $summary = TeachingExamples::mistakeSummary($this->lesson);

        $this->assertEquals([$this->review->id], $summary->reviews()->pluck('reviews.id')->all());
    }

    public function test_a_lesson_lists_its_exercises_in_order(): void
    {
        TeachingExamples::exercise($this->lesson, ['position' => 2]);
        TeachingExamples::exercise($this->lesson, ['position' => 1]);

        $this->assertSame([1, 2], $this->lesson->exercises()->pluck('position')->all());
    }

    public function test_a_new_exercise_has_no_attempt_yet(): void
    {
        $exercise = TeachingExamples::exercise($this->lesson)->fresh();

        $this->assertSame(0, $exercise->attempts);
        $this->assertNull($exercise->is_correct);
        $this->assertNull($exercise->answer_status);
        $this->assertSame(ExerciseStatus::Ready, $exercise->status);
        $this->assertSame(ExerciseType::FixCode, $exercise->type);
    }

    public function test_the_exercise_keeps_the_check_result(): void
    {
        $exercise = TeachingExamples::exercise($this->lesson);
        $exercise->update(['check_result' => ['syntax_ok' => true, 'tests_passed' => false], 'answer_status' => ExerciseAnswerStatus::Evaluated]);

        $this->assertEquals(['syntax_ok' => true, 'tests_passed' => false], $exercise->fresh()->check_result);
    }

    public function test_the_hidden_tests_and_the_solution_never_go_to_the_page(): void
    {
        $exercise = TeachingExamples::exercise($this->lesson);

        $this->assertArrayNotHasKey('hidden_tests', $exercise->toArray());
        $this->assertArrayNotHasKey('solution', $exercise->toArray());
        $this->assertArrayNotHasKey('fixed_code', $exercise->toArray());
    }
}
