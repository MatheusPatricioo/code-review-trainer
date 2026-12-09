<?php

declare(strict_types=1);

namespace App\UseCases\Placement;

use App\Enums\PlacementStatus;
use App\Jobs\ExtractResumeTechnologiesJob;
use App\Models\PlacementTest;
use App\Repositories\PlacementTestRepository;
use App\Repositories\TrainingSettingsRepository;
use Illuminate\Http\UploadedFile;

/**
 * Keeps the resume on the local disk just long enough for the local extraction, which runs in the queue.
 */
final class StartResumePlacement
{
    public function __construct(
        private readonly PlacementTestRepository $placements,
        private readonly TrainingSettingsRepository $settings,
    ) {}

    public function execute(UploadedFile $resume): PlacementTest
    {
        $extension = strtolower($resume->getClientOriginalExtension());
        $path = $resume->storeAs((string) config('placement.resume.directory'), bin2hex(random_bytes(16)).'.'.$extension, 'local');
        $test = $this->placements->create($this->settings->current()->track, PlacementStatus::Extracting);

        ExtractResumeTechnologiesJob::dispatch($test->id, (string) $path);

        return $test;
    }
}
