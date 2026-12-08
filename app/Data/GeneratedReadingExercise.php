<?php

declare(strict_types=1);

namespace App\Data;

/**
 * The generator's answer, before PHP checks it. Lines are quoted as code excerpts, never counted by the model.
 */
final readonly class GeneratedReadingExercise
{
    /**
     * @param  list<string>  $branchExcerpts
     * @param  list<string>  $sampleCalls
     */
    public function __construct(
        public string $subjectName,
        public string $code,
        public ?string $callExpression,
        // "provider/model" that actually wrote it (the local one after a fallback).
        public string $generatedBy,
        public ?string $variable = null,
        public ?string $lineExcerpt = null,
        public ?int $occurrence = null,
        public array $branchExcerpts = [],
        public ?string $referenceDescription = null,
        public array $sampleCalls = [],
    ) {}
}
