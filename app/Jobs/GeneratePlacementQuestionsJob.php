<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\PlacementStatus;
use App\Exceptions\InvalidGeneratedContentException;
use App\Exceptions\InvalidLlmResponseException;
use App\Jobs\Middleware\RetryWhenLlmRateLimited;
use App\Models\PlacementTest;
use App\Repositories\PlacementTestRepository;
use App\UseCases\Placement\GeneratePlacementQuestions;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Generates the questions of the current placement round in the queue. An unavailable model fails the job so it runs
 * again; an invalid answer or the last failed try marks the placement as failed, and the page offers to try again.
 */
final class GeneratePlacementQuestionsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $backoff = 30;

    public function __construct(public readonly int $placementTestId) {}

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return [app(RetryWhenLlmRateLimited::class)];
    }

    public function handle(GeneratePlacementQuestions $generate, PlacementTestRepository $placements): void
    {
        $test = $this->waitingTest();

        if ($test === null) {
            return;
        }

        try {
            $generate->execute($test);
        } catch (InvalidLlmResponseException|InvalidGeneratedContentException $exception) {
            $placements->markStatus($test, PlacementStatus::Failed, $exception->getMessage());
        }
    }

    public function failed(Throwable $exception): void
    {
        $test = $this->waitingTest();

        if ($test !== null) {
            app(PlacementTestRepository::class)->markStatus($test, PlacementStatus::Failed, $exception->getMessage());
        }
    }

    private function waitingTest(): ?PlacementTest
    {
        $test = PlacementTest::query()->find($this->placementTestId);

        return $test?->status === PlacementStatus::GeneratingQuestions ? $test : null;
    }
}
