<?php

declare(strict_types=1);

namespace Tests\Feature\Teaching;

use App\Enums\ExerciseFormat;
use App\Enums\ExerciseType;
use App\Enums\XpSource;
use App\Models\Exercise;
use App\Models\XpTransaction;
use App\Services\Teaching\ParsonsBlocks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\TeachingExamples;
use Tests\TestCase;

/**
 * Feature 12: the blocks format (Parsons), from opening the exercise to the help in steps.
 */
class BlocksExerciseTest extends TestCase
{
    use RefreshDatabase;

    private const string FALSE_BLOCK = '    if (in_array($orderId, $charges, true)) {';

    private Exercise $exercise;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        config(['xp.bonuses.exercise_solved' => 10, 'xp.exercise_format_multipliers.blocks' => 0.5, 'xp.exercise_help_costs' => [2, 5, 10], 'teaching.help_every_wrong_answers' => 2]);
        // Dev 1 opens gaps, which this step does not have yet: the closest easier format is blocks.
        $lesson = TeachingExamples::lesson(TeachingExamples::failedReview());
        $this->exercise = TeachingExamples::exercise($lesson, [
            'starting_code' => TeachingExamples::BUGGY_CODE,
            'hidden_tests' => TeachingExamples::HIDDEN_TESTS,
            'solution' => TeachingExamples::FIXED_CODE,
            'parsons_blocks' => TeachingExamples::FIXED_CODE_BLOCKS,
            'parsons_distractors' => [['code' => self::FALSE_BLOCK, 'replaces' => 1]],
            'hint' => 'Pense no que acontece quando o mesmo pedido chega duas vezes.',
        ]);
    }

    public function test_the_exercise_opens_as_blocks_with_one_instruction_for_the_format(): void
    {
        $this->openExercise()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('exercise.format.value', 'blocks')
            ->where('exercise.format.label', 'Blocos')
            ->where('exercise.format.instruction', 'Coloque os blocos na ordem certa. 1 bloco não faz parte da solução.'));
    }

    public function test_the_format_is_kept_once_the_exercise_opens(): void
    {
        $this->openExercise();

        $this->assertSame(ExerciseFormat::Blocks, $this->exercise->refresh()->format);
    }

    public function test_the_page_gets_every_block_and_the_false_one_mixed_but_not_the_solution(): void
    {
        $this->openExercise()->assertInertia(fn (AssertableInertia $page) => $page
            ->has('exercise.parsons.pieces', 6)
            ->where('solution', null));
    }

    public function test_the_buggy_code_is_shown_beside_the_blocks(): void
    {
        $this->openExercise()->assertInertia(fn (AssertableInertia $page) => $page->where('exercise.buggyCode', TeachingExamples::BUGGY_CODE));
    }

    public function test_the_right_order_solves_the_exercise(): void
    {
        $this->openExercise();

        $this->answer($this->rightOrder())->assertRedirect("/exercises/{$this->exercise->id}");

        $this->exercise->refresh();
        $this->assertTrue($this->exercise->is_correct);
        $this->assertTrue($this->exercise->isOver());
        $this->assertSame(TeachingExamples::FIXED_CODE, $this->exercise->answer);
    }

    public function test_a_wrong_order_says_how_many_blocks_are_out_of_place_but_not_which(): void
    {
        $this->openExercise();

        $this->answer($this->orderWithTheFalseBlock());

        $this->exercise->refresh();
        $this->assertFalse($this->exercise->is_correct);
        $this->assertSame('1 bloco está fora do lugar.', $this->exercise->feedback);
    }

    public function test_blocks_have_no_limit_of_attempts(): void
    {
        $this->openExercise();

        $this->wrongAnswers(4);

        $this->assertFalse($this->exercise->refresh()->isOver());
    }

    public function test_the_help_is_not_available_before_two_wrong_answers(): void
    {
        $this->openExercise();
        $this->wrongAnswers(1);

        $this->post("/exercises/{$this->exercise->id}/help");

        $this->assertSame(0, $this->exercise->refresh()->help_step);
    }

    public function test_after_two_wrong_answers_the_help_is_offered_but_does_not_open_by_itself(): void
    {
        $this->openExercise();
        $this->wrongAnswers(2);

        $this->openExercise()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('exercise.help.step', 0)
            ->where('exercise.help.canOpenNext', true)
            ->where('exercise.help.nextCost', 2)
            ->where('exercise.help.hint', null));
    }

    public function test_the_first_help_step_shows_the_hint_and_costs_xp(): void
    {
        $this->openExercise();
        $this->wrongAnswers(2);

        $this->post("/exercises/{$this->exercise->id}/help");

        $this->assertSame([1, 2], [$this->exercise->refresh()->help_step, $this->exercise->help_xp_spent]);
        $this->openExercise()->assertInertia(fn (AssertableInertia $page) => $page->where('exercise.help.hint', 'Pense no que acontece quando o mesmo pedido chega duas vezes.'));
    }

    public function test_the_next_help_step_needs_two_more_wrong_answers(): void
    {
        $this->openExercise();
        $this->wrongAnswers(2);
        $this->post("/exercises/{$this->exercise->id}/help");

        $this->post("/exercises/{$this->exercise->id}/help");

        $this->assertSame(1, $this->exercise->refresh()->help_step);
    }

    public function test_the_second_help_step_takes_out_the_false_block_and_locks_the_first_block(): void
    {
        $this->reachHelpStep(2);

        $pieces = (new ParsonsBlocks)->pieces(TeachingExamples::FIXED_CODE_BLOCKS, [['code' => self::FALSE_BLOCK, 'replaces' => 1]], $this->exercise->id);
        $this->openExercise()->assertInertia(fn (AssertableInertia $page) => $page
            ->has('exercise.parsons.pieces', 5)
            ->where('exercise.parsons.lockedFirstId', array_search(TeachingExamples::FIXED_CODE_BLOCKS[0], $pieces, true))
            ->where('exercise.format.instruction', 'Coloque os blocos na ordem certa.')
            ->where('exercise.help.spent', 7));
    }

    public function test_the_last_help_step_shows_the_answer_key_and_ends_the_exercise_as_wrong(): void
    {
        $this->reachHelpStep(3);

        $this->exercise->refresh();
        $this->assertTrue($this->exercise->isOver());
        $this->assertFalse($this->exercise->is_correct);
        $this->openExercise()->assertInertia(fn (AssertableInertia $page) => $page->where('solution.code', TeachingExamples::FIXED_CODE));
    }

    public function test_solving_with_blocks_gives_half_of_the_exercise_xp(): void
    {
        $this->openExercise();

        $this->answer($this->rightOrder());

        $this->assertSame(5, XpTransaction::query()->where('source', XpSource::Exercise)->value('amount'));
    }

    public function test_opening_the_answer_key_takes_the_xp_of_every_help_step(): void
    {
        $this->reachHelpStep(3);

        $this->assertSame(-17, XpTransaction::query()->where('source', XpSource::Exercise)->value('amount'));
    }

    public function test_an_exercise_without_blocks_keeps_the_editor(): void
    {
        $this->exercise->update(['parsons_blocks' => null, 'parsons_distractors' => null]);

        $this->openExercise()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('exercise.format.value', 'free')
            ->where('exercise.parsons', null));
    }

    public function test_a_concept_question_has_no_format(): void
    {
        $this->exercise->update(['type' => ExerciseType::Concept]);

        $this->openExercise()->assertInertia(fn (AssertableInertia $page) => $page->where('exercise.format', null));
    }

    /**
     * @return TestResponse<Response>
     */
    private function openExercise(): TestResponse
    {
        return $this->get("/exercises/{$this->exercise->id}");
    }

    /**
     * @param  list<int>  $pieceIds
     * @return TestResponse<Response>
     */
    private function answer(array $pieceIds): TestResponse
    {
        return $this->post("/exercises/{$this->exercise->id}/answer", ['blocks' => $pieceIds]);
    }

    private function wrongAnswers(int $count): void
    {
        for ($answer = 0; $answer < $count; $answer++) {
            $this->answer($this->orderWithTheFalseBlock());
        }
    }

    private function reachHelpStep(int $step): void
    {
        $this->openExercise();

        for ($opened = 0; $opened < $step; $opened++) {
            $this->wrongAnswers(2);
            $this->post("/exercises/{$this->exercise->id}/help");
        }
    }

    /**
     * @return list<int>
     */
    private function rightOrder(): array
    {
        return $this->idsOf(TeachingExamples::FIXED_CODE_BLOCKS);
    }

    /**
     * @return list<int>
     */
    private function orderWithTheFalseBlock(): array
    {
        return $this->idsOf(array_replace(TeachingExamples::FIXED_CODE_BLOCKS, [1 => self::FALSE_BLOCK]));
    }

    /**
     * @param  list<string>  $codes
     * @return list<int>
     */
    private function idsOf(array $codes): array
    {
        $pieces = (new ParsonsBlocks)->pieces(TeachingExamples::FIXED_CODE_BLOCKS, [['code' => self::FALSE_BLOCK, 'replaces' => 1]], $this->exercise->id);

        return array_map(fn (string $code): int => (int) array_search($code, $pieces, true), $codes);
    }
}
