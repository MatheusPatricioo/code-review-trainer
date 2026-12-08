<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Data\ReadingExerciseSpecification;
use App\Enums\ReadingExerciseStatus;
use App\Exceptions\InvalidLlmResponseException;
use App\Jobs\Middleware\RetryWhenLlmRateLimited;
use App\UseCases\Reading\GenerateReadingExercise;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Generates a reading exercise on demand. A rejected exercise (it did not run, timed out, was ambiguous
 * or its description did not hold) or an invalid answer leads to a new try, up to the attempt limit.
 */
final class GenerateReadingExerciseJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 10;

    public int $backoff = 60;

    public function __construct(
        public readonly ReadingExerciseSpecification $specification,
        public readonly int $attempt = 1,
    ) {}

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return [app(RetryWhenLlmRateLimited::class)];
    }

    public function handle(GenerateReadingExercise $generateReadingExercise): void
    {
        try {
            $exercise = $generateReadingExercise->execute($this->specification);
        } catch (InvalidLlmResponseException $exception) {
            Log::info('Generated reading exercise discarded.', ['attempt' => $this->attempt, 'problem' => $exception->getMessage()]);
            $this->tryAgain();

            return;
        }

        if ($exercise->status === ReadingExerciseStatus::Rejected) {
            $this->tryAgain();
        }
    }

    private function tryAgain(): void
    {
        if ($this->attempt < (int) config('reading.max_generation_attempts')) {
            self::dispatch($this->specification, $this->attempt + 1);
        }
    }
}
