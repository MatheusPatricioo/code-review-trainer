<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use App\Enums\Level;

/**
 * Reference time of a pull request (spec, section 6.1), from the size of the diff, the level and the difficulty
 * (formula in config/scoring.php).
 */
final class ReferenceTimeCalculator
{
    /**
     * @param  array<string, float>  $levelMultipliers  Keyed by level value.
     */
    public function __construct(
        private readonly int $baseSeconds,
        private readonly int $secondsPerChangedLine,
        private readonly int $secondsPerFile,
        private readonly array $levelMultipliers,
        private readonly float $difficultyStep,
    ) {}

    public function seconds(string $diff, int $fileCount, Level $level, int $difficulty): int
    {
        $sizeSeconds = $this->baseSeconds
            + $this->secondsPerChangedLine * $this->changedLines($diff)
            + $this->secondsPerFile * $fileCount;

        $multiplier = ($this->levelMultipliers[$level->value] ?? 1.0) * (1 + $this->difficultyStep * ($difficulty - 1));

        return (int) round($sizeSeconds * $multiplier);
    }

    /**
     * Added and removed lines, without the "---" and "+++" file headers.
     */
    public function changedLines(string $diff): int
    {
        $changed = array_filter(
            explode("\n", $diff),
            fn (string $line): bool => (str_starts_with($line, '+') && ! str_starts_with($line, '+++'))
                || (str_starts_with($line, '-') && ! str_starts_with($line, '---')),
        );

        return count($changed);
    }

    /**
     * Time spent over the reference: below 1 is faster than the reference.
     */
    public function speedRatio(int $timeSpentSeconds, int $referenceSeconds): float
    {
        if ($referenceSeconds <= 0) {
            return 0.0;
        }

        return round($timeSpentSeconds / $referenceSeconds, 2);
    }
}
