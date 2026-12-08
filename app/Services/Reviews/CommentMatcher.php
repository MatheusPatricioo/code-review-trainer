<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use App\Data\AnswerKey;
use App\Data\CommentMatch;
use App\Data\ReviewComment;
use App\Services\PullRequests\LineMatcher;

/**
 * Matches each review comment (same file, nearby line) to an answer key issue, an acceptable alternative, or nothing (false positive).
 */
final class CommentMatcher
{
    public function __construct(private readonly LineMatcher $lineMatcher) {}

    /**
     * @param  list<ReviewComment>  $comments
     * @return list<CommentMatch>
     */
    public function match(AnswerKey $answerKey, array $comments): array
    {
        return array_map(fn (ReviewComment $comment): CommentMatch => new CommentMatch(
            $comment,
            $this->matchingIssueIndex($answerKey, $comment),
            $this->matchesAlternative($answerKey, $comment),
        ), $comments);
    }

    private function matchingIssueIndex(AnswerKey $answerKey, ReviewComment $comment): ?int
    {
        foreach ($answerKey->issues as $index => $issue) {
            if ($issue->file === $comment->file && $this->lineMatcher->lineMatches($comment->line, $issue->lines)) {
                return $index;
            }
        }

        return null;
    }

    private function matchesAlternative(AnswerKey $answerKey, ReviewComment $comment): bool
    {
        foreach ($answerKey->acceptableAlternatives as $alternative) {
            if ($alternative->file === $comment->file && $this->lineMatcher->lineMatches($comment->line, $alternative->lines)) {
                return true;
            }
        }

        return false;
    }
}
