<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use App\Data\AnswerKey;
use App\Data\CommentMatch;
use App\Data\ReviewComment;
use App\Services\PullRequests\LineMatcher;

/**
 * Matches each review comment to an answer key issue, an acceptable alternative, or nothing (false positive).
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
            $this->matchingIssueIndex($answerKey, $comment->line),
            $this->matchesAlternative($answerKey, $comment->line),
        ), $comments);
    }

    private function matchingIssueIndex(AnswerKey $answerKey, int $line): ?int
    {
        foreach ($answerKey->issues as $index => $issue) {
            if ($this->lineMatcher->lineMatches($line, $issue->lines)) {
                return $index;
            }
        }

        return null;
    }

    private function matchesAlternative(AnswerKey $answerKey, int $line): bool
    {
        foreach ($answerKey->acceptableAlternatives as $alternative) {
            if ($this->lineMatcher->lineMatches($line, $alternative->lines)) {
                return true;
            }
        }

        return false;
    }
}
