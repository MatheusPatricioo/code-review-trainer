<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\IssueSeverity;

final readonly class AnswerKey
{
    /**
     * @param  list<AnswerKeyIssue>  $issues
     * @param  list<AcceptableAlternative>  $acceptableAlternatives
     */
    public function __construct(
        public array $issues,
        public array $acceptableAlternatives,
    ) {}

    public function hasIssues(): bool
    {
        return $this->issues !== [];
    }

    /**
     * @param  array{issues?: list<array<string, mixed>>, acceptable_alternatives?: list<array<string, mixed>>}  $stored
     */
    public static function fromArray(array $stored): self
    {
        return new self(
            array_map(fn (array $issue): AnswerKeyIssue => new AnswerKeyIssue(
                new LineRange((int) $issue['line_start'], (int) $issue['line_end']),
                IssueSeverity::from($issue['severity']),
                (string) $issue['title'],
                (string) $issue['explanation'],
                (string) ($issue['suggested_fix'] ?? ''),
            ), $stored['issues'] ?? []),
            array_map(fn (array $alternative): AcceptableAlternative => new AcceptableAlternative(
                new LineRange((int) $alternative['line_start'], (int) $alternative['line_end']),
                (string) $alternative['explanation'],
            ), $stored['acceptable_alternatives'] ?? []),
        );
    }

    /**
     * @return array{issues: list<array<string, mixed>>, acceptable_alternatives: list<array<string, mixed>>}
     */
    public function toArray(): array
    {
        return [
            'issues' => array_map(fn (AnswerKeyIssue $issue): array => [
                'line_start' => $issue->lines->start,
                'line_end' => $issue->lines->end,
                'severity' => $issue->severity->value,
                'title' => $issue->title,
                'explanation' => $issue->explanation,
                'suggested_fix' => $issue->suggestedFix,
            ], $this->issues),
            'acceptable_alternatives' => array_map(fn (AcceptableAlternative $alternative): array => [
                'line_start' => $alternative->lines->start,
                'line_end' => $alternative->lines->end,
                'explanation' => $alternative->explanation,
            ], $this->acceptableAlternatives),
        ];
    }
}
