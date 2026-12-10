<?php

declare(strict_types=1);

namespace App\Services\Audit;

use App\Data\AnswerKey;
use App\Data\AnswerKeyAuditComparison;

/**
 * The answer key audit (spec, section 8.9) agrees when the validator confirms that every issue exists and is
 * explained right, and finds no problem the answer key left out.
 */
final class AnswerKeyAuditComparator
{
    /**
     * @param  list<array{id: string, exists: bool, explanation_correct: bool, notes: string}>  $issueChecks
     * @param  bool|null  $matchesOriginalBug  Only for a real bug pull request: whether the answer key matches the original fix.
     */
    public function compare(
        AnswerKey $answerKey,
        array $issueChecks,
        string $unlistedProblem,
        ?bool $matchesOriginalBug = null,
        string $originalBugNotes = '',
    ): AnswerKeyAuditComparison {
        $checksById = [];

        foreach ($issueChecks as $check) {
            $checksById[$check['id']] = $check;
        }

        $divergences = [];

        foreach ($answerKey->issues as $issue) {
            $check = $checksById[$issue->id] ?? null;

            if ($check === null || ! $check['exists'] || ! $check['explanation_correct']) {
                $divergences[] = ['type' => 'issue_not_confirmed', 'original' => $issue->title, 'audit' => trim((string) ($check['notes'] ?? ''))];
            }
        }

        if (trim($unlistedProblem) !== '') {
            $divergences[] = ['type' => 'unlisted_problem', 'original' => null, 'audit' => trim($unlistedProblem)];
        }

        if ($matchesOriginalBug === false) {
            $divergences[] = ['type' => 'original_bug_mismatch', 'original' => null, 'audit' => trim($originalBugNotes)];
        }

        return new AnswerKeyAuditComparison($divergences === [], $divergences);
    }
}
