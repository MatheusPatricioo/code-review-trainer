<?php

declare(strict_types=1);

namespace App\Data;

/**
 * What goes to the training repository for one pull request: only the code, the title and the description, never the
 * answer key.
 */
final readonly class GitPullRequestPublication
{
    /**
     * @param  array<string, string|null>  $baseFiles  path => content before the change (null: the file does not exist yet)
     * @param  array<string, string|null>  $headFiles  path => content after the change (null: the file is deleted)
     */
    public function __construct(
        public string $branch,
        public string $title,
        public string $description,
        public array $baseFiles,
        public array $headFiles,
    ) {}
}
