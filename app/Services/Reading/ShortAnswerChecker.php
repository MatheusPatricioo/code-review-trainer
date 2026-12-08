<?php

declare(strict_types=1);

namespace App\Services\Reading;

use App\Data\ExecutedValue;
use App\Enums\ReadingExerciseType;
use LogicException;

/**
 * Checks a short answer in PHP, with simple normalization (spaces, quotes, ways of writing a value or a number).
 */
final class ShortAnswerChecker
{
    public function __construct(private readonly ReadingAnswerMatcher $valueMatcher) {}

    public function isCorrect(ReadingExerciseType $type, ExecutedValue $expected, string $answer): bool
    {
        return match ($type) {
            ReadingExerciseType::PredictOutput, ReadingExerciseType::TraceVariable => $this->valueMatcher->matches($answer, $expected),
            ReadingExerciseType::CountIterations => $this->number($answer, '/^(\d+)\s*(vezes|vez|x)?$/iu') === $expected->export,
            ReadingExerciseType::WhichBranch => $this->number($answer, '/^(?:linha\s*)?(\d+)$/iu') === $expected->export,
            ReadingExerciseType::ExplainFunction, ReadingExerciseType::NameMismatch => throw new LogicException("A {$type->value} answer is an explanation, not a short answer."),
        };
    }

    private function number(string $answer, string $pattern): ?string
    {
        return preg_match($pattern, trim($answer), $matches) === 1 ? (string) (int) $matches[1] : null;
    }
}
