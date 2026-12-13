<?php

declare(strict_types=1);

namespace Tests\Feature\Teaching;

use App\Enums\ExerciseAnswerStatus;
use App\Enums\ExerciseFormat;
use App\Models\Exercise;
use App\Models\Lesson;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\TeachingExamples;
use Tests\TestCase;

/**
 * Feature 12: the format adjusts itself from the last exercises, and always says why.
 */
class ExerciseFormatAdjustmentTest extends TestCase
{
    use RefreshDatabase;

    private Lesson $earlierLesson;

    private Exercise $exercise;

    private int $position = 0;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        // Both Dev 1 (default: gaps); the earlier lesson is about another topic.
        $this->earlierLesson = TeachingExamples::lesson(TeachingExamples::failedReview(), ['topic' => 'race conditions']);
        $this->exercise = TeachingExamples::exercise(TeachingExamples::lesson(TeachingExamples::failedReview()), $this->scaffolding());
    }

    public function test_three_right_in_a_row_open_the_next_exercise_in_a_harder_format(): void
    {
        $this->finished(ExerciseFormat::Gaps, right: true, times: 3);

        $this->get("/exercises/{$this->exercise->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('exercise.format.value', 'skeleton')
            ->where('exercise.format.reason', 'Desafio aumentou: você acertou 3 seguidas.'));
    }

    public function test_two_wrong_in_a_row_offer_an_easier_format_without_imposing_it(): void
    {
        $this->finished(ExerciseFormat::Gaps, right: false, times: 2);

        $this->get("/exercises/{$this->exercise->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('exercise.format.value', 'gaps')
            ->where('exercise.format.easierOffer', 'Blocos'));
    }

    public function test_taking_the_offer_opens_the_easier_format_and_says_it_was_my_choice(): void
    {
        $this->finished(ExerciseFormat::Gaps, right: false, times: 2);
        $this->get("/exercises/{$this->exercise->id}");

        $this->post("/exercises/{$this->exercise->id}/easier-format")->assertRedirect("/exercises/{$this->exercise->id}");

        $this->get("/exercises/{$this->exercise->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('exercise.format.value', 'blocks')
            ->where('exercise.format.reason', 'Você escolheu tentar com Blocos primeiro.')
            ->where('exercise.format.easierOffer', null));
    }

    public function test_an_easier_format_is_not_taken_without_the_offer(): void
    {
        $this->get("/exercises/{$this->exercise->id}");

        $this->post("/exercises/{$this->exercise->id}/easier-format");

        $this->assertSame(ExerciseFormat::Gaps, $this->exercise->refresh()->format);
    }

    public function test_the_offer_ends_with_the_first_attempt(): void
    {
        $this->finished(ExerciseFormat::Gaps, right: false, times: 2);
        $this->get("/exercises/{$this->exercise->id}");
        $this->exercise->update(['attempts' => 1, 'is_correct' => false]);

        $this->post("/exercises/{$this->exercise->id}/easier-format");

        $this->assertSame(ExerciseFormat::Gaps, $this->exercise->refresh()->format);
    }

    public function test_a_concept_solved_with_blocks_comes_back_harder_to_confirm_it(): void
    {
        $this->earlierLesson->update(['topic' => 'job idempotency']);
        $this->finished(ExerciseFormat::Blocks, right: true, times: 1);

        $this->get("/exercises/{$this->exercise->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('exercise.format.value', 'gaps')
            ->where('exercise.format.reason', 'Para confirmar que aprendeu: da última vez neste conceito você usou blocos, agora vai sem esse apoio.'));
    }

    public function test_an_exercise_still_going_on_does_not_count(): void
    {
        $this->finished(ExerciseFormat::Gaps, right: true, times: 2);
        TeachingExamples::exercise($this->earlierLesson, [...$this->scaffolding(), 'position' => 9, 'format' => ExerciseFormat::Gaps, 'is_correct' => false, 'attempts' => 1]);

        $this->get("/exercises/{$this->exercise->id}")->assertInertia(fn (AssertableInertia $page) => $page->where('exercise.format.value', 'gaps'));
    }

    private function finished(ExerciseFormat $format, bool $right, int $times): void
    {
        for ($exercise = 0; $exercise < $times; $exercise++) {
            TeachingExamples::exercise($this->earlierLesson, [
                ...$this->scaffolding(),
                'position' => ++$this->position,
                'format' => $format,
                'is_correct' => $right,
                // Wrong: out of attempts (blocks end only with the answer key).
                'attempts' => $right ? 1 : 3,
                'help_step' => ! $right && $format === ExerciseFormat::Blocks ? 3 : 0,
                'answer_status' => ExerciseAnswerStatus::Evaluated,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function scaffolding(): array
    {
        return [
            'solution' => TeachingExamples::FIXED_CODE,
            'parsons_blocks' => TeachingExamples::FIXED_CODE_BLOCKS,
            'parsons_distractors' => [['code' => '    if (in_array($orderId, $charges, true)) {', 'replaces' => 1]],
            'gap_lines' => [5],
            'skeleton_code' => TeachingExamples::FIXED_CODE_SKELETON,
        ];
    }
}
