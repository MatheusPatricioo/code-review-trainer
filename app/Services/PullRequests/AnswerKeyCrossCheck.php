<?php

declare(strict_types=1);

namespace App\Services\PullRequests;

use App\Data\AnswerKey;
use App\Data\BlindReviewFinding;
use App\Data\CrossCheckResult;
use App\Data\LineRange;

/**
 * Compares the answer key with the blind review of the independent validator (spec, section 5.4).
 */
final class AnswerKeyCrossCheck
{
    public function __construct(private readonly LineMatcher $lineMatcher) {}

    /**
     * Accepts the answer key only when the blind review found each of its issues (same file, overlapping lines)
     * and no relevant problem that the answer key does not list as an issue or acceptable alternative.
     * A clean pull request therefore needs a blind review without relevant findings.
     *
     * @param  list<BlindReviewFinding>  $findings
     */
    public function check(AnswerKey $answerKey, array $findings): CrossCheckResult
    {
        $problems = [];

        foreach ($answerKey->issues as $issue) {
            if (! $this->anyFindingMatches($findings, $issue->file, $issue->lines)) {
                $problems[] = "The validator did not find the answer key issue \"{$issue->title}\" ({$issue->file}:{$issue->lines->label()}).";
            }
        }

        foreach ($findings as $finding) {
            if ($finding->severity->isRelevant() && ! $this->answerKeyCovers($answerKey, $finding)) {
                $problems[] = "The validator found a {$finding->severity->value} issue at {$finding->file}:{$finding->lines->label()} that the answer key does not list: {$finding->explanation}";
            }
        }

        return new CrossCheckResult($problems === [], $problems);
    }

    /**
     * @param  list<BlindReviewFinding>  $findings
     */
    private function anyFindingMatches(array $findings, string $file, LineRange $lines): bool
    {
        foreach ($findings as $finding) {
            if ($finding->file === $file && $this->lineMatcher->rangesMatch($finding->lines, $lines)) {
                return true;
            }
        }

        return false;
    }

    private function answerKeyCovers(AnswerKey $answerKey, BlindReviewFinding $finding): bool
    {
        foreach ([...$answerKey->issues, ...$answerKey->acceptableAlternatives] as $listed) {
            if ($listed->file === $finding->file && $this->lineMatcher->rangesMatch($finding->lines, $listed->lines)) {
                return true;
            }
        }

        return false;
    }
}
