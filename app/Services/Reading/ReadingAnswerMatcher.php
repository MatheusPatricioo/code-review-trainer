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

    private function normalize(string $written): string
    {
        $normalized = (string) preg_replace('/\s+/', ' ', trim($written));
        $normalized = (string) preg_replace('/\s*(=>|[\[\](){},:])\s*/', '$1', $normalized);
        $normalized = (string) preg_replace('/,([\])])/', '$1', $normalized);
        $normalized = str_replace('"', "'", $normalized);

        if (in_array(strtolower($normalized), ['true', 'false', 'null'], true)) {
            return strtolower($normalized);
        }

        return $normalized;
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
