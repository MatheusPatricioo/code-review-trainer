<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use App\Data\AnswerKey;
use App\Data\CommentMatch;
use App\Data\LineRange;
use App\Data\SubmittedComment;
use App\Services\PullRequests\LineMatcher;

/**
 * Matches each comment to an answer key issue, an acceptable alternative, or nothing (false positive).
 * Done in PHP, never by the LLM. Exact lines come first, so a comment on a distractor next to an issue
 * is not swallowed by the tolerance:
 *   1. an issue whose lines the comment covers;
 *   2. a distractor whose lines the comment covers → false positive;
 *   3. an issue within the tolerance;
 *   4. an acceptable alternative within the tolerance.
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
        return array_map(fn (SubmittedComment $comment): CommentMatch => $this->matchOne($answerKey, $comment), $comments);
    }

    private function matchOne(AnswerKey $answerKey, SubmittedComment $comment): CommentMatch
    {
        $exactIssue = $this->issueIndex($answerKey, $comment, fn (LineRange $lines): bool => $this->lineMatcher->rangesOverlap($comment->lines, $lines));

        if ($exactIssue !== null) {
            return new CommentMatch($comment, $exactIssue, isAlternative: false);
        }

        if ($this->coversDistractor($answerKey, $comment)) {
            return new CommentMatch($comment, issueIndex: null, isAlternative: false);
        }

        $nearbyIssue = $this->issueIndex($answerKey, $comment, fn (LineRange $lines): bool => $this->lineMatcher->rangesMatch($comment->lines, $lines));

        return new CommentMatch($comment, $nearbyIssue, $nearbyIssue === null && $this->matchesAlternative($answerKey, $comment));
    }

    /**
     * @param  callable(LineRange): bool  $linesMatch
     */
    private function issueIndex(AnswerKey $answerKey, SubmittedComment $comment, callable $linesMatch): ?int
    {
        foreach ($answerKey->issues as $index => $issue) {
            if ($issue->file === $comment->file && $linesMatch($issue->lines)) {
                return $index;
            }
        }

        return null;
    }

    private function coversDistractor(AnswerKey $answerKey, SubmittedComment $comment): bool
    {
        foreach ($answerKey->distractors as $distractor) {
            if ($distractor->file === $comment->file && $this->lineMatcher->rangesOverlap($comment->lines, $distractor->lines)) {
                return true;
            }
        }

        return false;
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
