<?php

declare(strict_types=1);

namespace App\Data;

final readonly class GeneratedReadingExercise
{
    public function __construct(
        public string $construct,
        public string $functionCode,
        public string $callExpression,
        // "provider/model" that actually wrote it (the local model after a fallback).
        public string $generatedBy,
    ) {}
}
