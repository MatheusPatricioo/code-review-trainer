<?php

declare(strict_types=1);

namespace App\Data;

/**
 * Where a comment points in the answer key, decided only by its line.
 */
final readonly class CommentMatch
{
    public function __construct(
        public ReviewComment $comment,
        public ?int $issueIndex,
        public bool $isAlternative,
    ) {}

    public function isFalsePositive(): bool
    {
        return $this->issueIndex === null && ! $this->isAlternative;
    }
}
