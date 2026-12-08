<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\Severity;

/**
 * The hidden answer key of a pull request, stored with the keys of the spec (feature 2, item 3).
 */
final readonly class AnswerKey
{
    /**
     * @param  list<AnswerKeyIssue>  $issues
     * @param  list<AcceptableAlternative>  $acceptableAlternatives
     * @param  list<Distractor>  $distractors
     * @param  list<string>  $expectedDeepDiveConcepts  Only for dev_3 pull requests.
     */
    public function __construct(
        public array $issues,
        public array $acceptableAlternatives,
        public array $distractors,
        public ?ConceptQuestion $conceptQuestion,
        public ?PullRequestConsequences $consequences,
        public array $expectedDeepDiveConcepts,
    ) {}

    public function hasIssues(): bool
    {
        return $this->issues !== [];
    }

    /**
     * @param  array<string, mixed>  $stored
     */
    public static function fromArray(array $stored): self
    {
        $conceptQuestion = $stored['concept_question'] ?? null;
        $consequences = $stored['consequences'] ?? null;

        return new self(
            array_map(fn (array $issue): AnswerKeyIssue => new AnswerKeyIssue(
                (string) $issue['id'],
                (string) $issue['file'],
                self::lines($issue),
                Severity::from($issue['severity']),
                (string) $issue['title'],
                (string) $issue['explanation'],
                (string) ($issue['fix'] ?? ''),
            ), $stored['issues'] ?? []),
            array_map(fn (array $alternative): AcceptableAlternative => new AcceptableAlternative(
                (string) $alternative['file'],
                self::lines($alternative),
                (string) $alternative['explanation'],
            ), $stored['acceptable_alternative_findings'] ?? []),
            array_map(fn (array $distractor): Distractor => new Distractor(
                (string) $distractor['file'],
                self::lines($distractor),
                (string) $distractor['why_it_is_correct'],
            ), $stored['distractors'] ?? []),
            $conceptQuestion === null ? null : new ConceptQuestion((string) $conceptQuestion['question'], (string) $conceptQuestion['expected_answer']),
            $consequences === null ? null : new PullRequestConsequences(
                (string) $consequences['approve_and_merge'],
                (string) $consequences['request_changes'],
                (string) $consequences['comment'],
            ),
            array_values(array_map('strval', $stored['expected_deep_dive_concepts'] ?? [])),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'issues' => array_map(fn (AnswerKeyIssue $issue): array => [
                'id' => $issue->id,
                'file' => $issue->file,
                'line_start' => $issue->lines->start,
                'line_end' => $issue->lines->end,
                'title' => $issue->title,
                'explanation' => $issue->explanation,
                'severity' => $issue->severity->value,
                'fix' => $issue->fix,
            ], $this->issues),
            'acceptable_alternative_findings' => array_map(fn (AcceptableAlternative $alternative): array => [
                'file' => $alternative->file,
                'line_start' => $alternative->lines->start,
                'line_end' => $alternative->lines->end,
                'explanation' => $alternative->explanation,
            ], $this->acceptableAlternatives),
            'distractors' => array_map(fn (Distractor $distractor): array => [
                'file' => $distractor->file,
                'line_start' => $distractor->lines->start,
                'line_end' => $distractor->lines->end,
                'why_it_is_correct' => $distractor->whyItIsCorrect,
            ], $this->distractors),
            'concept_question' => $this->conceptQuestion === null ? null : [
                'question' => $this->conceptQuestion->question,
                'expected_answer' => $this->conceptQuestion->expectedAnswer,
            ],
            'consequences' => $this->consequences === null ? null : [
                'approve_and_merge' => $this->consequences->approveAndMerge,
                'request_changes' => $this->consequences->requestChanges,
                'comment' => $this->consequences->comment,
            ],
            'expected_deep_dive_concepts' => $this->expectedDeepDiveConcepts,
        ];
    }

    /**
     * @param  array<string, mixed>  $stored
     */
    private static function lines(array $stored): LineRange
    {
        return new LineRange((int) $stored['line_start'], (int) $stored['line_end']);
    }
}
