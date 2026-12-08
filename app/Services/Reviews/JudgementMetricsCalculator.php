<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use App\Data\SubmittedComment;
use App\Enums\Severity;

/**
 * The judgement metrics computed in PHP (spec, section 6). "Relevant" comments are all comments that are not nits.
 */
final class JudgementMetricsCalculator
{
    /**
     * Nits for each relevant comment (all nits and no relevant comment count against one).
     *
     * @param  list<SubmittedComment>  $comments
     */
    public function noiseRatio(array $comments): float
    {
        $nits = count($this->nits($comments));

        if ($nits === 0) {
            return 0.0;
        }

        return $nits / max(1, count($comments) - $nits);
    }

    /**
     * Share of the relevant comments that suggest a fix; full when there is no relevant comment.
     *
     * @param  list<SubmittedComment>  $comments
     */
    public function actionability(array $comments): float
    {
        $relevant = array_filter($comments, fn (SubmittedComment $comment): bool => $comment->severity !== Severity::Nit);

        if ($relevant === []) {
            return 1.0;
        }

        $withFix = array_filter($relevant, fn (SubmittedComment $comment): bool => $comment->hasSuggestedFix());

        return count($withFix) / count($relevant);
    }

    /**
     * @param  list<SubmittedComment>  $comments
     * @return list<SubmittedComment>
     */
    private function nits(array $comments): array
    {
        return array_values(array_filter($comments, fn (SubmittedComment $comment): bool => $comment->severity === Severity::Nit));
    }
}
