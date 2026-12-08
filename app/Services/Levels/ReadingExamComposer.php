<?php

declare(strict_types=1);

namespace App\Services\Levels;

use App\Data\ReadingExamPlan;

/**
 * Composes the reading level exam (feature 7 decisions): always the same size; the core goes through the unlocked
 * constructs in order, the adaptive part takes the constructs with the lowest accuracy, then the ones never tried.
 */
final class ReadingExamComposer
{
    public function __construct(
        private readonly int $coreSize,
        private readonly int $adaptiveSize,
    ) {}

    /**
     * @param  non-empty-list<string>  $unlockedConstructs  in config order
     * @param  array<string, float>  $constructAccuracies
     */
    public function compose(array $unlockedConstructs, array $constructAccuracies): ReadingExamPlan
    {
        $tried = array_intersect_key($constructAccuracies, array_flip($unlockedConstructs));
        asort($tried);
        $weakestFirst = [...array_keys($tried), ...array_values(array_diff($unlockedConstructs, array_keys($tried)))];

        return new ReadingExamPlan($this->cycle($unlockedConstructs, $this->coreSize), $this->cycle($weakestFirst, $this->adaptiveSize));
    }

    /**
     * @param  non-empty-list<string>  $constructs
     * @return list<string>
     */
    private function cycle(array $constructs, int $size): array
    {
        return array_map(fn (int $position): string => $constructs[$position % count($constructs)], $size > 0 ? range(0, $size - 1) : []);
    }
}
