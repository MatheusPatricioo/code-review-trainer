<?php

declare(strict_types=1);

namespace App\Data;

/**
 * The hidden answer key of a concept challenge.
 */
final readonly class ConceptAnswerKey
{
    /**
     * @param  list<string>  $keyPoints  what a correct answer must say
     */
    public function __construct(
        public array $keyPoints,
        public string $explanation,
        public string $whyQuestion,
        public string $whyExpectedAnswer,
    ) {}

    /**
     * @param  array<string, mixed>  $answerKey
     */
    public static function fromArray(array $answerKey): self
    {
        return new self(
            array_values(array_map('strval', $answerKey['key_points'])),
            (string) $answerKey['explanation'],
            (string) $answerKey['why_question'],
            (string) $answerKey['why_expected_answer'],
        );
    }

    /**
     * @return array{key_points: list<string>, explanation: string, why_question: string, why_expected_answer: string}
     */
    public function toArray(): array
    {
        return [
            'key_points' => $this->keyPoints,
            'explanation' => $this->explanation,
            'why_question' => $this->whyQuestion,
            'why_expected_answer' => $this->whyExpectedAnswer,
        ];
    }
}
