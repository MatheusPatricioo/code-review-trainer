<?php

declare(strict_types=1);

namespace App\Services\Reading;

use App\Data\ReadingExerciseSpecification;
use App\Enums\ReadingExerciseType;
use Illuminate\Support\Arr;

/**
 * Draws the type and the construct of the next exercise from what the stage offers.
 */
final class ReadingExerciseSpecificationPicker
{
    public function pick(int $stage, ?ReadingExerciseType $type = null, ?string $construct = null): ReadingExerciseSpecification
    {
        return new ReadingExerciseSpecification(
            $type ?? ReadingExerciseType::from((string) Arr::random($this->availableTypes($stage))),
            $construct ?? (string) Arr::random($this->unlockedConstructs($stage)),
            $stage,
        );
    }

    /**
     * The constructs of this stage and the ones before it, in config order.
     *
     * @return non-empty-list<string>
     */
    public function unlockedConstructs(int $stage): array
    {
        $stages = config('reading.stages');

        return array_values(array_merge(...array_map(
            fn (int $number): array => $stages[$number]['unlocks'],
            array_filter(array_keys($stages), fn (int $number): bool => $number <= $stage),
        )));
    }

    /**
     * The types of the stage whose right answer comes from running the code (the level exam uses only these).
     *
     * @return list<ReadingExerciseType>
     */
    public function executionTypes(int $stage): array
    {
        return array_values(array_filter(
            array_map(fn (string $type): ReadingExerciseType => ReadingExerciseType::from($type), $this->availableTypes($stage)),
            fn (ReadingExerciseType $type): bool => $type->isAnsweredByExecution(),
        ));
    }

    /**
     * @return list<string>
     */
    private function availableTypes(int $stage): array
    {
        return array_values(array_diff(config('reading.types'), config("reading.stages.{$stage}.excluded_types") ?? []));
    }
}
