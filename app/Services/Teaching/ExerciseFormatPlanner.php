<?php

declare(strict_types=1);

namespace App\Services\Teaching;

use App\Enums\ExerciseFormat;
use App\Enums\Level;
use App\Models\Exercise;

/**
 * Feature 12: the format a code exercise opens in. Pure PHP, apart from the screens.
 */
final class ExerciseFormatPlanner
{
    public function formatFor(Exercise $exercise, Level $level): ExerciseFormat
    {
        $wanted = ExerciseFormat::defaultFor($level);

        // The closest format the exercise has the scaffolding for: easier ones first, then harder ones.
        for ($format = $wanted; $format !== null; $format = $format->easier()) {
            if ($this->canShow($exercise, $format)) {
                return $format;
            }
        }

        for ($format = $wanted->harder(); $format !== null; $format = $format->harder()) {
            if ($this->canShow($exercise, $format)) {
                return $format;
            }
        }

        return ExerciseFormat::Free;
    }

    public function canShow(Exercise $exercise, ExerciseFormat $format): bool
    {
        return match ($format) {
            ExerciseFormat::Blocks => ! empty($exercise->parsons_blocks),
            ExerciseFormat::Gaps => ! empty($exercise->gap_lines),
            // shortcut: the skeleton comes in step 4 of feature 12; until then it is never available.
            ExerciseFormat::Skeleton => false,
            ExerciseFormat::Free => true,
        };
    }
}
