<?php

declare(strict_types=1);

namespace App\UseCases\Reading;

use App\Enums\ReadingAttemptStatus;
use App\Jobs\EvaluateReadingExplanationJob;
use App\Models\ReadingAttempt;

/**
 * Sends an explanation whose evaluation failed back to the queue. Any other attempt is left as it is.
 */
final class EvaluateReadingExplanationAgain
{
    public function execute(ReadingAttempt $attempt): void
    {
        if ($attempt->status !== ReadingAttemptStatus::EvaluationFailed) {
            return;
        }

        $attempt->update(['status' => ReadingAttemptStatus::Evaluating, 'evaluation_error' => null]);

        EvaluateReadingExplanationJob::dispatch($attempt->id);
    }
}
