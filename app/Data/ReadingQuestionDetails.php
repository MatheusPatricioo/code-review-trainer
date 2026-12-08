<?php

declare(strict_types=1);

namespace App\Data;

/**
 * What a reading question points at. Lines are those of the code shown to me, counted from 1.
 */
final readonly class ReadingQuestionDetails
{
    /**
     * @param  list<int>  $candidateLines  which_branch: the first line of each branch I choose from
     */
    public function __construct(
        public ?string $variable = null,
        public ?int $line = null,
        public ?int $occurrence = null,
        public array $candidateLines = [],
    ) {}

    /**
     * @return array{variable?: string, line?: int, occurrence?: int, candidate_lines?: list<int>}
     */
    public function toArray(): array
    {
        return array_filter([
            'variable' => $this->variable,
            'line' => $this->line,
            'occurrence' => $this->occurrence,
            'candidate_lines' => $this->candidateLines,
        ], fn (mixed $value): bool => $value !== null && $value !== []);
    }

    /**
     * @param  array{variable?: string, line?: int, occurrence?: int, candidate_lines?: list<int>}|null  $details
     */
    public static function fromArray(?array $details): self
    {
        return new self(
            $details['variable'] ?? null,
            isset($details['line']) ? (int) $details['line'] : null,
            isset($details['occurrence']) ? (int) $details['occurrence'] : null,
            array_map(intval(...), $details['candidate_lines'] ?? []),
        );
    }
}
