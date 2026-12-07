<?php

declare(strict_types=1);

namespace App\Services\PullRequests;

final class NumberedCode
{
    /**
     * Prefixes every line with its number ("12| code"), the way the validator sees the file.
     */
    public function format(string $code): string
    {
        $lines = explode("\n", $code);
        $width = strlen((string) count($lines));

        return implode("\n", array_map(
            fn (string $line, int $index): string => str_pad((string) ($index + 1), $width, ' ', STR_PAD_LEFT).'| '.$line,
            $lines,
            array_keys($lines),
        ));
    }
}
