<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\Level;
use App\Enums\PullRequestOrigin;
use App\Enums\PullRequestScope;
use App\Enums\Track;

final readonly class GeneratedPullRequest
{
    /**
     * @param  list<PullRequestFile>  $files
     */
    public function __construct(
        public Track $track,
        public Level $level,
        public PullRequestTopic $topic,
        public int $difficulty,
        public string $title,
        public string $description,
        public array $files,
        public AnswerKey $answerKey,
        // "provider/model" that actually wrote it (the local model after a fallback).
        public string $generatedBy,
        public PullRequestScope $scope = PullRequestScope::Isolated,
        /** @var list<string> training codebase modules involved */
        public array $modules = [],
        public PullRequestOrigin $origin = PullRequestOrigin::Generated,
        public ?int $realBugSourceId = null,
    ) {}
}
