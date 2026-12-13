<?php

declare(strict_types=1);

namespace App\Services\Teaching;

/**
 * Gaps exercise (feature 12): the solution with 1 to 3 key lines left blank for me to write. Pure PHP: the filled
 * program then goes through the usual check (hidden tests and correction).
 */
final class GapLines
{
    /**
     * @param  list<int>  $gapLines  line numbers of the solution, from 1
     */
    public function problemWith(string $solution, array $gapLines): ?string
    {
        $lines = $this->lines($solution);

        foreach ($gapLines as $number) {
            $line = $lines[$number - 1] ?? null;

            if ($line === null) {
                return "The gap line {$number} is not in the solution.";
            }

            if (trim($line) === '' || trim($line) === '<?php') {
                return "The gap line {$number} is blank or the opening tag: a gap must be a line of code.";
            }
        }

        return null;
    }

    /**
     * The solution line by line, with the gap lines hidden (only their indentation shows).
     *
     * @param  list<int>  $gapLines
     * @return list<array{kind: 'code', text: string}|array{kind: 'gap', index: int, indent: string}>
     */
    public function template(string $solution, array $gapLines): array
    {
        $template = [];

        foreach ($this->lines($solution) as $position => $line) {
            $gapIndex = array_search($position + 1, $gapLines, true);

            $template[] = $gapIndex === false
                ? ['kind' => 'code', 'text' => $line]
                : ['kind' => 'gap', 'index' => (int) $gapIndex, 'indent' => $this->indentOf($line)];
        }

        return $template;
    }

    /**
     * The program with my lines in the gaps (in the order of $gapLines). A line without indentation gets the
     * indentation of the gap.
     *
     * @param  list<int>  $gapLines
     * @param  list<string>  $written
     */
    public function fill(string $solution, array $gapLines, array $written): string
    {
        $lines = $this->lines($solution);

        foreach ($gapLines as $index => $number) {
            $text = rtrim(str_replace(["\r", "\n"], ' ', $written[$index] ?? ''));
            $lines[$number - 1] = $text === '' || $this->indentOf($text) !== '' ? $text : $this->indentOf($lines[$number - 1]).$text;
        }

        return implode("\n", $lines);
    }

    /**
     * My lines back from a program filled before (to keep them on the page), or empty ones.
     *
     * @param  list<int>  $gapLines
     * @return list<string>
     */
    public function writtenLines(?string $filled, string $solution, array $gapLines): array
    {
        $filledLines = $filled === null ? [] : $this->lines($filled);
        $sameShape = count($filledLines) === count($this->lines($solution));

        return array_map(fn (int $number): string => $sameShape ? trim($filledLines[$number - 1]) : '', $gapLines);
    }

    /**
     * @return list<string>
     */
    private function lines(string $code): array
    {
        return preg_split('/\R/', $code) ?: [];
    }

    private function indentOf(string $line): string
    {
        return substr($line, 0, strlen($line) - strlen(ltrim($line)));
    }
}
