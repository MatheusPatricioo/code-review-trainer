<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\CommentResult;

final readonly class CommentOutcome
{
    public function __construct(
        public ReviewComment $comment,
        public CommentResult $result,
        public ?int $issueIndex,
        public string $feedback,
    ) {}
}
