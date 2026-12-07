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
     * @param  list<BlindReviewFinding>  $findings
     */
    public function check(AnswerKey $answerKey, array $findings): CrossCheckResult
    {
        $problems = [];

        foreach ($answerKey->issues as $issue) {
            if (! $this->anyFindingMatches($findings, $issue->lines)) {
                $problems[] = "The validator did not find the answer key issue \"{$issue->title}\" (lines {$issue->lines->label()}).";
            }
        }

        foreach ($findings as $finding) {
            if ($finding->severity->isRelevant() && ! $this->answerKeyCovers($answerKey, $finding)) {
                $problems[] = "The validator found a {$finding->severity->value} issue at lines {$finding->lines->label()} that the answer key does not list: {$finding->explanation}";
            }
        }

        return new CrossCheckResult($problems === [], $problems);
    }

    /**
     * @param  list<BlindReviewFinding>  $findings
     */
    private function anyFindingMatches(array $findings, LineRange $lines): bool
    {
        foreach ($findings as $finding) {
            if ($this->lineMatcher->rangesMatch($finding->lines, $lines)) {
                return true;
            }
        }

        return false;
    }

    private function answerKeyCovers(AnswerKey $answerKey, BlindReviewFinding $finding): bool
    {
        foreach ([...$answerKey->issues, ...$answerKey->acceptableAlternatives] as $listed) {
            if ($this->lineMatcher->rangesMatch($finding->lines, $listed->lines)) {
                return true;
            }
        }

        return false;
    }
}
