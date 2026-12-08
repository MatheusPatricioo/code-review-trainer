<?php

declare(strict_types=1);

namespace App\Data;

/**
 * A generated exercise that passed the PHP checks: final code and name, located lines and the question.
 */
final readonly class ReadingExerciseDraft
{
    /**
     * @param  list<string>  $sampleCalls
     */
    public function __construct(
        public string $code,
        public string $subjectName,
        public int $lineCount,
        public ?string $callExpression,
        public ReadingQuestionDetails $details,
        public string $question,
        public ?string $referenceDescription,
        public array $sampleCalls,
    ) {}
}
