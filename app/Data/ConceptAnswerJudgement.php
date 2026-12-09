<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\WhyVerdict;

/**
 * What the validator judged in my answer to a concept challenge: only language, never numbers.
 */
final readonly class ConceptAnswerJudgement
{
    /**
     * @param  list<int>  $coveredKeyPoints  indexes (from 0) of the answer key points my answer covers correctly
     * @param  list<string>  $wrongStatements  technically wrong statements found in my answer
     */
    public function __construct(
        public array $coveredKeyPoints,
        public array $wrongStatements,
        public WhyVerdict $whyVerdict,
        public string $feedback,
        public string $judgedBy,
    ) {}
}
