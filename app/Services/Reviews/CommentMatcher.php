<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use App\Data\AnswerKey;
use App\Data\CommentMatch;
use App\Data\SubmittedComment;
use App\Services\PullRequests\LineMatcher;

/**
 * Matches each comment (same file, overlapping lines within the tolerance) to an answer key issue,
 * an acceptable alternative, or nothing (false positive). Done in PHP, never by the LLM.
 */
final class CommentMatcher
{
    public function __construct(private readonly LineMatcher $lineMatcher) {}

    /**
     * @param  list<SubmittedComment>  $comments
     * @return list<CommentMatch>
     */
    public function match(AnswerKey $answerKey, array $comments): array
    {
        return array_map(fn (SubmittedComment $comment): CommentMatch => new CommentMatch(
            $comment,
            $this->matchingIssueIndex($answerKey, $comment),
            $this->matchesAlternative($answerKey, $comment),
        ), $comments);
    }

    private function matchingIssueIndex(AnswerKey $answerKey, SubmittedComment $comment): ?int
    {
        foreach ($answerKey->issues as $index => $issue) {
            if ($issue->file === $comment->file && $this->lineMatcher->rangesMatch($comment->lines, $issue->lines)) {
                return $index;
            }
        }

        return null;
    }

    private function matchesAlternative(AnswerKey $answerKey, SubmittedComment $comment): bool
    {
        foreach ($answerKey->acceptableAlternatives as $alternative) {
            if ($alternative->file === $comment->file && $this->lineMatcher->rangesMatch($comment->lines, $alternative->lines)) {
                return true;
            }
        }

        return false;
    }
}
