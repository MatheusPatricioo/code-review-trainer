<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Reading;

use App\Enums\ReadingExerciseType;
use App\Services\Reading\ReadingExerciseSpecificationPicker;
use Tests\TestCase;

class ReadingExerciseSpecificationPickerTest extends TestCase
{
    private ReadingExerciseSpecificationPicker $picker;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'reading.types' => ['predict_output', 'count_iterations'],
            'reading.stages' => [
                1 => ['unlocks' => ['conditionals'], 'excluded_types' => ['count_iterations']],
                2 => ['unlocks' => ['loops_and_arrays']],
            ],
        ]);

        $this->picker = new ReadingExerciseSpecificationPicker;
    }

    public function test_it_asks_for_the_given_stage(): void
    {
        $this->assertSame(2, $this->picker->pick(2)->stage);
    }

    public function test_the_first_stage_offers_only_its_own_constructs(): void
    {
        $this->assertSame('conditionals', $this->picker->pick(1)->construct);
    }

    public function test_a_later_stage_offers_its_constructs_and_the_ones_before(): void
    {
        $constructs = array_values(array_unique(array_map(fn (): string => $this->picker->pick(2)->construct, range(1, 40))));

        $this->assertEqualsCanonicalizing(['conditionals', 'loops_and_arrays'], $constructs);
    }

    public function test_a_stage_never_offers_its_excluded_types(): void
    {
        $types = array_unique(array_map(fn (): ReadingExerciseType => $this->picker->pick(1)->type, range(1, 20)), SORT_REGULAR);

        $this->assertSame([ReadingExerciseType::PredictOutput], array_values($types));
    }

    public function test_it_can_ask_for_one_type_only(): void
    {
        $this->assertSame(ReadingExerciseType::CountIterations, $this->picker->pick(2, ReadingExerciseType::CountIterations)->type);
    }
}
