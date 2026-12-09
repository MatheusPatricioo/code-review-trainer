<?php

declare(strict_types=1);

namespace App\Services\Challenges;

use App\Enums\Level;
use App\Enums\TrainingFormat;
use Closure;

/**
 * Decides in PHP which format comes next, with the proportions of each level of config/tracks/ai.php
 * (more concepts in ai_fundamentals, more pull requests in ai_applied and ai_architecture).
 */
final class TrainingFormatDraw
{
    /** @var Closure(): float */
    private readonly Closure $randomFraction;

    /**
     * @param  array<string, array<string, int>>  $proportions  level => format => weight
     * @param  (Closure(): float)|null  $randomFraction  A number from 0 (inclusive) to 1 (exclusive); random by default.
     */
    public function __construct(
        private readonly array $proportions,
        ?Closure $randomFraction = null,
    ) {
        $this->randomFraction = $randomFraction ?? fn (): float => random_int(0, PHP_INT_MAX - 1) / PHP_INT_MAX;
    }

    public function for(Level $level): TrainingFormat
    {
        $weights = $this->proportions[$level->value] ?? [];
        $total = array_sum($weights);

        if ($total <= 0) {
            return TrainingFormat::PullRequest;
        }

        $point = ($this->randomFraction)() * $total;

        foreach ($weights as $format => $weight) {
            $point -= $weight;

            if ($point < 0) {
                return TrainingFormat::from($format);
            }
        }

        return TrainingFormat::PullRequest;
    }
}
