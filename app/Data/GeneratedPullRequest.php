<?php

declare(strict_types=1);

namespace App\Data;

final readonly class GeneratedPullRequest
{
    public function __construct(
        public PullRequestTopic $topic,
        public string $title,
        public string $description,
        public string $filePath,
        public string $code,
        public AnswerKey $answerKey,
        // "provider/model" that actually wrote it (the local model after a fallback).
        public string $generatedBy,
    ) {}
}
