<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use App\Data\AnswerKey;
use App\Enums\ReviewAction;

/**
 * The simulated consequence of the action (spec, section 3.1). It comes with the answer key, written for this
 * pull request (with or without issues), so it costs no extra LLM call.
 */
final class ConsequenceSelector
{
    public function select(ReviewAction $action, AnswerKey $answerKey): string
    {
        $consequences = $answerKey->consequences;

        if ($consequences === null) {
            return $this->fallback($action, $answerKey->hasIssues());
        }

        return match ($action) {
            ReviewAction::ApproveAndMerge => $consequences->approveAndMerge,
            ReviewAction::RequestChanges => $consequences->requestChanges,
            ReviewAction::Comment => $consequences->comment,
        };
    }

    /**
     * Only for answer keys without consequences; the generator always writes them.
     */
    private function fallback(ReviewAction $action, bool $hasIssues): string
    {
        return match ($action) {
            ReviewAction::ApproveAndMerge => $hasIssues ? 'O PR foi mergeado com um problema e ele chegou à produção.' : 'Merge feito, pipeline verde.',
            ReviewAction::RequestChanges => $hasIssues ? 'O autor recebeu o pedido de mudança.' : 'O PR estava correto e a entrega atrasou.',
            ReviewAction::Comment => 'O PR continua aberto, esperando uma decisão.',
        };
    }
}
