<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\PlacementStatus;
use App\Models\PlacementTest;
use App\Repositories\PlacementTestRepository;
use App\UseCases\Placement\ExtractResumeTechnologies;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Extracts the technical list of the resume in the queue (the local model may take a minute). It runs only once: the
 * resume is deleted right after the try, so a failure keeps the error and I can type the list in by hand.
 */
final class ExtractResumeTechnologiesJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 300;

    public function __construct(
        public readonly int $placementTestId,
        public readonly string $resumePath,
    ) {}

    public function handle(ExtractResumeTechnologies $extract): void
    {
        $test = PlacementTest::query()->find($this->placementTestId);

        if ($test === null) {
            Storage::disk('local')->delete($this->resumePath);

            return;
        }

        $extract->execute($test, $this->resumePath);
    }

    public function failed(Throwable $exception): void
    {
        Storage::disk('local')->delete($this->resumePath);

        $test = PlacementTest::query()->find($this->placementTestId);

        if ($test !== null) {
            app(PlacementTestRepository::class)->markStatus($test, PlacementStatus::ExtractionFailed, $exception->getMessage());
        }
    }
}
