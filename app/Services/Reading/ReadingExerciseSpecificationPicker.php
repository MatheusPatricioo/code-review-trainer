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
    public function pick(int $stage, ?ReadingExerciseType $type = null): ReadingExerciseSpecification
    {
        $stages = config('reading.stages');
        $excludedTypes = $stages[$stage]['excluded_types'] ?? [];

        $availableTypes = array_values(array_diff(config('reading.types'), $excludedTypes));
        $availableConstructs = array_merge(...array_map(
            fn (int $number): array => $stages[$number]['unlocks'],
            array_filter(array_keys($stages), fn (int $number): bool => $number <= $stage),
        ));

        return new ReadingExerciseSpecification(
            $type ?? ReadingExerciseType::from((string) Arr::random($availableTypes)),
            (string) Arr::random($availableConstructs),
            $stage,
        );
    }
}
