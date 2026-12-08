<?php

declare(strict_types=1);

namespace App\Services\Reviews;

/**
 * "5 min 17 s", for the review times shown on screen.
 */
final class DurationLabel
{
    public static function format(int $seconds): string
    {
        $minutes = intdiv($seconds, 60);
        $remainingSeconds = $seconds % 60;

        return match (true) {
            $minutes === 0 => "{$remainingSeconds} s",
            $remainingSeconds === 0 => "{$minutes} min",
            default => "{$minutes} min {$remainingSeconds} s",
        };
    }
}
