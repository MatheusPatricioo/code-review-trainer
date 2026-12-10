<?php

declare(strict_types=1);

namespace App\Data;

final readonly class AuthorGitCommit
{
    public function __construct(
        public string $message,
        // Lines added plus removed, to judge the size of the commit.
        public int $changedLines,
        public int $changedFiles,
    ) {}
}
