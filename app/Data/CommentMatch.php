<?php

declare(strict_types=1);

namespace App\Data;

final readonly class CommentMatch
{
    public function __construct(
        public SubmittedComment $comment,
        public ?int $issueIndex,
        public bool $isAlternative,
    ) {}

    public function isFalsePositive(): bool
    {
        return $this->issueIndex === null && ! $this->isAlternative;
    }
}
