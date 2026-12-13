<?php

declare(strict_types=1);

namespace App\Services\Git;

use App\Data\FetchedGitReviewComment;
use App\Data\LineRange;
use App\Data\SubmittedComment;
use App\Enums\Severity;

/**
 * A line comment of GitHub or GitLab as a comment of the app. They have no severity field, so it comes from a prefix
 * ("blocker: ...", "[nit] ..."); without one it is major, the default of the review page. A "suggestion" block is the
 * suggested fix.
 */
final class GitReviewCommentParser
{
    private const string SEVERITY_PREFIX = '/^\s*[\[*]*(blocker|major|minor|nit)(?:\**:\**|\]\**:?)\s*/i';

    private const string SUGGESTION = '/```suggestion[^\n]*\n(.*?)\n?```/s';

    public function parse(FetchedGitReviewComment $comment): SubmittedComment
    {
        $body = trim(mb_scrub($comment->body, 'UTF-8'));
        $severity = Severity::Major;
        $suggestedFix = null;

        if (preg_match(self::SEVERITY_PREFIX, $body, $prefix) === 1) {
            $severity = Severity::from(strtolower($prefix[1]));
            $body = trim(substr($body, strlen($prefix[0])));
        }

        if (preg_match(self::SUGGESTION, str_replace("\r\n", "\n", $body), $suggestion) === 1) {
            $suggestedFix = $suggestion[1];
            $body = trim(str_replace($suggestion[0], '', str_replace("\r\n", "\n", $body)));
        }

        return new SubmittedComment($comment->path, new LineRange($comment->lineStart, $comment->lineEnd), $severity, $body === '' ? $comment->body : $body, $suggestedFix);
    }
}
