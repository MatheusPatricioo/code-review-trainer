<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Teaching;

use App\Data\ExerciseFormatHistory;
use App\Data\ExerciseOutcome;
use App\Enums\ExerciseFormat;
use App\Enums\ExerciseType;
use App\Enums\Level;
use App\Models\Exercise;
use App\Services\Teaching\ExerciseFormatPlanner;
use PHPUnit\Framework\TestCase;

/**
 * Feature 12: the automatic adjustment of the format, from what happened in the last exercises.
 */
class ExerciseFormatProgressionTest extends TestCase
{
    private ExerciseFormatPlanner $planner;

    private Exercise $exercise;

    protected function setUp(): void
    {
        parent::setUp();

        $this->planner = new ExerciseFormatPlanner;
        // Has the scaffolding of every format.
        $this->exercise = new Exercise([
            'type' => ExerciseType::FixCode,
            'parsons_blocks' => ['a();', 'b();'],
            'parsons_distractors' => [['code' => 'c();', 'replaces' => 1]],
            'gap_lines' => [3],
            'skeleton_code' => "<?php\n\nfunction a(): void\n{\n}\n",
        ]);
    }

    public function test_without_history_the_level_default_comes_without_a_reason(): void
    {
        $decision = $this->planner->decide($this->exercise, Level::Dev1, new ExerciseFormatHistory);

        $this->assertSame([ExerciseFormat::Gaps, null, false], [$decision->format, $decision->reason, $decision->offerEasier]);
    }

    public function test_the_format_of_the_last_exercise_continues(): void
    {
        $history = $this->history([$this->right(ExerciseFormat::Skeleton)]);

        $decision = $this->planner->decide($this->exercise, Level::Dev1, $history);

        $this->assertSame([ExerciseFormat::Skeleton, null], [$decision->format, $decision->reason]);
    }

    public function test_three_right_in_a_row_in_a_format_make_the_next_one_harder(): void
    {
        $history = $this->history([$this->right(ExerciseFormat::Gaps), $this->right(ExerciseFormat::Gaps), $this->right(ExerciseFormat::Gaps)]);

        $decision = $this->planner->decide($this->exercise, Level::Dev1, $history);

        $this->assertSame([ExerciseFormat::Skeleton, 'Desafio aumentou: você acertou 3 seguidas.'], [$decision->format, $decision->reason]);
    }

    public function test_two_right_in_a_row_are_not_enough(): void
    {
        $history = $this->history([$this->right(ExerciseFormat::Gaps), $this->right(ExerciseFormat::Gaps), $this->wrong(ExerciseFormat::Gaps)]);

        $this->assertSame(ExerciseFormat::Gaps, $this->planner->decide($this->exercise, Level::Dev1, $history)->format);
    }

    public function test_right_answers_in_another_format_do_not_count_for_the_streak(): void
    {
        $history = $this->history([$this->right(ExerciseFormat::Gaps), $this->right(ExerciseFormat::Gaps), $this->right(ExerciseFormat::Blocks)]);

        $this->assertSame(ExerciseFormat::Gaps, $this->planner->decide($this->exercise, Level::Dev1, $history)->format);
    }

    public function test_three_right_in_the_free_editor_stay_in_the_free_editor(): void
    {
        $history = $this->history([$this->right(ExerciseFormat::Free), $this->right(ExerciseFormat::Free), $this->right(ExerciseFormat::Free)]);

        $decision = $this->planner->decide($this->exercise, Level::Dev3, $history);

        $this->assertSame([ExerciseFormat::Free, null], [$decision->format, $decision->reason]);
    }

    public function test_two_wrong_in_a_row_offer_an_easier_format_without_changing_it(): void
    {
        $history = $this->history([$this->wrong(ExerciseFormat::Gaps), $this->wrong(ExerciseFormat::Gaps)]);

        $decision = $this->planner->decide($this->exercise, Level::Dev1, $history);

        $this->assertSame([ExerciseFormat::Gaps, true], [$decision->format, $decision->offerEasier]);
    }

    public function test_one_wrong_does_not_offer_an_easier_format(): void
    {
        $history = $this->history([$this->wrong(ExerciseFormat::Gaps), $this->right(ExerciseFormat::Gaps)]);

        $this->assertFalse($this->planner->decide($this->exercise, Level::Dev1, $history)->offerEasier);
    }

    public function test_nothing_easier_than_blocks_is_offered(): void
    {
        $history = $this->history([$this->wrong(ExerciseFormat::Blocks), $this->wrong(ExerciseFormat::Blocks)]);

        $this->assertFalse($this->planner->decide($this->exercise, Level::Reading, $history)->offerEasier);
    }

    public function test_a_concept_solved_with_blocks_comes_back_harder_to_confirm_it(): void
    {
        $history = $this->history([$this->right(ExerciseFormat::Blocks)], lastOfConcept: $this->right(ExerciseFormat::Blocks));

        $decision = $this->planner->decide($this->exercise, Level::Reading, $history);

        $this->assertSame(ExerciseFormat::Gaps, $decision->format);
        $this->assertSame('Para confirmar que aprendeu: da última vez neste conceito você usou blocos, agora vai sem esse apoio.', $decision->reason);
    }

    public function test_a_concept_solved_with_help_comes_back_harder_to_confirm_it(): void
    {
        $withHelp = new ExerciseOutcome(ExerciseFormat::Gaps, right: false, wrong: false, usedHelp: true);
        $history = $this->history([$withHelp], lastOfConcept: $withHelp);

        $decision = $this->planner->decide($this->exercise, Level::Dev1, $history);

        $this->assertSame(ExerciseFormat::Skeleton, $decision->format);
        $this->assertStringContainsString('você usou ajuda', (string) $decision->reason);
    }

    public function test_a_concept_solved_without_support_does_not_force_a_harder_format(): void
    {
        $history = $this->history([$this->right(ExerciseFormat::Gaps)], lastOfConcept: $this->right(ExerciseFormat::Gaps));

        $this->assertSame(ExerciseFormat::Gaps, $this->planner->decide($this->exercise, Level::Dev1, $history)->format);
    }

    public function test_a_new_level_starts_at_its_default_and_says_so(): void
    {
        $history = new ExerciseFormatHistory([], null, $this->right(ExerciseFormat::Gaps));

        $decision = $this->planner->decide($this->exercise, Level::Dev2, $history);

        $this->assertSame([ExerciseFormat::Skeleton, 'Formato do seu nível: Esqueleto.'], [$decision->format, $decision->reason]);
    }

    public function test_an_exercise_without_the_scaffolding_of_the_format_says_why_it_comes_in_another(): void
    {
        $exercise = new Exercise(['type' => ExerciseType::FixCode, 'parsons_blocks' => ['a();'], 'parsons_distractors' => []]);
        $history = $this->history([$this->right(ExerciseFormat::Gaps)]);

        $decision = $this->planner->decide($exercise, Level::Dev1, $history);

        $this->assertSame([ExerciseFormat::Blocks, 'Este exercício não tem o formato Lacunas: ele vem em Blocos.'], [$decision->format, $decision->reason]);
    }

    /**
     * @param  list<ExerciseOutcome>  $recent  most recent first
     */
    private function history(array $recent, ?ExerciseOutcome $lastOfConcept = null): ExerciseFormatHistory
    {
        return new ExerciseFormatHistory($recent, $lastOfConcept, $recent[0] ?? null);
    }

    private function right(ExerciseFormat $format): ExerciseOutcome
    {
        return new ExerciseOutcome($format, right: true, wrong: false, usedHelp: false);
    }

    private function wrong(ExerciseFormat $format): ExerciseOutcome
    {
        return new ExerciseOutcome($format, right: false, wrong: true, usedHelp: false);
    }
}
