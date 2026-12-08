<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Exceptions\InvalidLlmResponseException;
use App\Models\Review;
use App\UseCases\Teaching\ConsolidateMistakes;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Writes the consolidated summary of failed reviews in a row in the queue. An unavailable model fails the job
 * so it runs again later; an invalid answer (already retried once) is logged and given up.
 */
final class ConsolidateMistakesJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $backoff = 30;

    /**
     * @param  list<int>  $reviewIds  oldest first
     */
    public function __construct(public readonly array $reviewIds) {}

    public function handle(ConsolidateMistakes $consolidate): void
    {
        $reviews = Review::query()->whereIn('id', $this->reviewIds)->orderBy('id')->get()->all();

        if ($reviews === []) {
            return;
        }

        try {
            $consolidate->execute($reviews);
        } catch (InvalidLlmResponseException $exception) {
            Log::warning('Consolidated mistake summary given up.', ['reviews' => $this->reviewIds, 'problem' => $exception->getMessage()]);
        }
    }
}
