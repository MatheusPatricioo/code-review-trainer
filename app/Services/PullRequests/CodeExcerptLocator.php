<?php

declare(strict_types=1);

namespace App\Services\PullRequests;

use App\Data\LineRange;

/**
 * Finds the lines of a code excerpt quoted by the LLM, so line numbers come from PHP and not from the model's counting.
 */
final class CodeExcerptLocator
{
    public function locate(string $code, string $excerpt): ?LineRange
    {
        $excerptLines = array_values(array_filter(
            array_map($this->normalize(...), explode("\n", $excerpt)),
            fn (string $line): bool => $line !== '',
        ));

        if ($excerptLines === []) {
            return null;
        }

        $codeLines = array_map($this->normalize(...), explode("\n", $code));

        foreach (array_keys($codeLines) as $startIndex) {
            $endIndex = $this->matchFrom($codeLines, $startIndex, $excerptLines);

            if ($endIndex !== null) {
                return new LineRange($startIndex + 1, $endIndex + 1);
            }
        }

        return null;
    }

    /**
     * Matches every excerpt line, in order, against the next non-empty code lines.
     *
     * @param  list<string>  $codeLines
     * @param  list<string>  $excerptLines
     * @return int|null The index of the last matched code line.
     */
    private function matchFrom(array $codeLines, int $startIndex, array $excerptLines): ?int
    {
        $codeIndex = $startIndex;

        foreach ($excerptLines as $position => $excerptLine) {
            if ($position > 0) {
                $codeIndex = $this->nextNonEmptyIndex($codeLines, $codeIndex + 1);
            }

            if ($codeIndex === null || ! str_contains($codeLines[$codeIndex], $excerptLine)) {
                return null;
            }
        }

        return $codeIndex;
    }

    /**
     * @param  list<string>  $codeLines
     */
    private function nextNonEmptyIndex(array $codeLines, int $fromIndex): ?int
    {
        for ($index = $fromIndex; $index < count($codeLines); $index++) {
            if ($codeLines[$index] !== '') {
                return $index;
            }
        }

        return null;
    }

    private function normalize(string $line): string
    {
        return trim((string) preg_replace('/\s+/', ' ', $line));
    }
}
