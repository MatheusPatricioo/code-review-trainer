<?php

declare(strict_types=1);

namespace App\Services\Audit;

use App\Data\AuditComparison;
use App\Data\ReviewAssessment;

/**
 * Compares the original evaluation with an audit (spec, section 8.9). They agree with the same pass or fail decision
 * and a score difference up to the tolerance; different issues, false positives or verdict judgement are kept
 * as divergences to read.
 */
final class ReviewAuditComparator
{
    public function __construct(
        private readonly float $passingScore,
        private readonly float $scoreTolerance,
    ) {}

    public function compare(ReviewAssessment $original, ReviewAssessment $audit): AuditComparison
    {
        $originalPassed = $original->score >= $this->passingScore;
        $auditPassed = $audit->score >= $this->passingScore;
        $scoreIsClose = round(abs($original->score - $audit->score), 2) <= $this->scoreTolerance;

        $divergences = [];

        if ($originalPassed !== $auditPassed) {
            $divergences[] = ['type' => 'decision', 'original' => $this->decision($originalPassed), 'audit' => $this->decision($auditPassed)];
        }

        if (! $scoreIsClose) {
            $divergences[] = ['type' => 'score', 'original' => $original->score, 'audit' => $audit->score];
        }

        if ($audit->foundIssueIds !== null && $this->sorted($original->foundIssueIds ?? []) !== $this->sorted($audit->foundIssueIds)) {
            $divergences[] = ['type' => 'issues_found', 'original' => $this->sorted($original->foundIssueIds ?? []), 'audit' => $this->sorted($audit->foundIssueIds)];
        }

        if ($audit->falsePositiveCommentIndexes !== null && $this->sorted($original->falsePositiveCommentIndexes ?? []) !== $this->sorted($audit->falsePositiveCommentIndexes)) {
            $divergences[] = [
                'type' => 'false_positives',
                'original' => $this->sorted($original->falsePositiveCommentIndexes ?? []),
                'audit' => $this->sorted($audit->falsePositiveCommentIndexes),
            ];
        }

        if ($audit->verdictCorrect !== null && $original->verdictCorrect !== $audit->verdictCorrect) {
            $divergences[] = ['type' => 'verdict', 'original' => $original->verdictCorrect, 'audit' => $audit->verdictCorrect];
        }

        return new AuditComparison($auditPassed, $originalPassed === $auditPassed && $scoreIsClose, $divergences);
    }

    private function decision(bool $passed): string
    {
        return $passed ? 'approved' : 'failed';
    }

    /**
     * @template T of int|string
     *
     * @param  list<T>  $values
     * @return list<T>
     */
    private function sorted(array $values): array
    {
        sort($values);

        return array_values($values);
    }
}
