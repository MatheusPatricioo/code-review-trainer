<?php

declare(strict_types=1);

namespace App\Services\Reading;

use App\Data\ExecutedValue;

/**
 * Compares my typed answer with the value the code really returned.
 * Accepts the usual ways of writing the same PHP value: [1, 2], [1,2], 'abc', "abc", TRUE...
 */
final class ReadingAnswerMatcher
{
    public function matches(string $answer, ExecutedValue $executedValue): bool
    {
        $answer = trim($answer);

        if ($answer === '') {
            return false;
        }

        if ($executedValue->json === '') {
            return $this->matchesWrittenValue($answer, $executedValue->export);
        }

        $value = json_decode($executedValue->json, true);

        if (is_string($value) && $answer === $value) {
            return true;
        }

        $acceptedForms = array_map($this->normalize(...), [
            $executedValue->json,
            $executedValue->export,
            $this->toShortSyntax($value),
        ]);

        return in_array($this->normalize($answer), $acceptedForms, true);
    }

    /**
     * A value written as PHP (from the trace), with no JSON form: compares the writing, and a string also without quotes.
     */
    private function matchesWrittenValue(string $answer, string $written): bool
    {
        if (preg_match("/^'(.*)'$/s", $written, $quoted) === 1 && $answer === str_replace("\\'", "'", $quoted[1])) {
            return true;
        }

        return $this->normalize($answer) === $this->normalize($written);
    }

    private function normalize(string $written): string
    {
        $normalized = (string) preg_replace('/\s+/', ' ', trim($written));
        $normalized = (string) preg_replace('/\s*(=>|[\[\](){},:])\s*/', '$1', $normalized);
        $normalized = (string) preg_replace('/,([\])])/', '$1', $normalized);
        $normalized = str_replace('"', "'", $normalized);

        // TRUE, False, NULL... are the same constants, alone or inside an array.
        return (string) preg_replace_callback('/\b(true|false|null)\b/i', fn (array $constant): string => strtolower($constant[1]), $normalized);
    }

    private function toShortSyntax(mixed $value): string
    {
        if (! is_array($value)) {
            return is_string($value) ? var_export($value, true) : (string) json_encode($value);
        }

        if (array_is_list($value)) {
            return '['.implode(', ', array_map($this->toShortSyntax(...), $value)).']';
        }

        $pairs = [];

        foreach ($value as $key => $item) {
            $pairs[] = var_export($key, true).' => '.$this->toShortSyntax($item);
        }

        return '['.implode(', ', $pairs).']';
    }
}
