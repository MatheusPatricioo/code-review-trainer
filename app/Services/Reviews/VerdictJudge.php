<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use App\Data\AnswerKey;
use App\Data\AnswerKeyIssue;
use App\Enums\ReviewAction;

/**
 * Decides in PHP whether the action that finished the review was right (correct actions in config/review.php).
 */
final class VerdictJudge
{
    /**
     * @param  array{with_serious_issues: list<string>, with_minor_issues_only: list<string>, without_issues: list<string>}  $correctActions
     */
    public function __construct(private readonly array $correctActions) {}

    public function isCorrect(ReviewAction $action, AnswerKey $answerKey): bool
    {
        return in_array($action, $this->correctActions($answerKey), true);
    }

    /**
     * @return list<ReviewAction>
     */
    public function correctActions(AnswerKey $answerKey): array
    {
        return array_map(ReviewAction::from(...), $this->correctActions[$this->situationOf($answerKey)]);
    }

    private function situationOf(AnswerKey $answerKey): string
    {
        if (! $answerKey->hasIssues()) {
            return 'without_issues';
        }

        $hasSeriousIssue = array_filter($answerKey->issues, fn (AnswerKeyIssue $issue): bool => $issue->severity->isRelevant()) !== [];

        return $hasSeriousIssue ? 'with_serious_issues' : 'with_minor_issues_only';
    }
}
