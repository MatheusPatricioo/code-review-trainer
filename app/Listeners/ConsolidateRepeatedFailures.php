<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\ReviewEvaluated;
use App\Jobs\ConsolidateMistakesJob;
use App\Models\Review;
use App\UseCases\Teaching\FindRepeatedFailures;

/**
 * After failing several reviews in a row (config/teaching.php), asks for a consolidated mistake summary.
 */
final class ConsolidateRepeatedFailures
{
    public function __construct(private readonly FindRepeatedFailures $findRepeatedFailures) {}

    public function handle(ReviewEvaluated $event): void
    {
        if ($event->review->passed !== false) {
            return;
        }

        $failures = $this->findRepeatedFailures->execute();

        if ($failures !== null) {
            ConsolidateMistakesJob::dispatch(array_map(fn (Review $review): int => $review->id, $failures));
        }
    }
}
