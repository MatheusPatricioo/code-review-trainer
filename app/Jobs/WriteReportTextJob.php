<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Exceptions\InvalidLlmResponseException;
use App\Jobs\Middleware\RetryWhenLlmRateLimited;
use App\Models\ProgressReport;
use App\Repositories\ProgressReportRepository;
use App\UseCases\Progress\WriteReportText;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Writes the analysis of a report in the queue. An unavailable model fails the job so it runs again;
 * an invalid answer (already retried once) or the last failed try is kept on the report, which offers to write it again.
 */
final class WriteReportTextJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $backoff = 30;

    public function __construct(public readonly int $reportId) {}

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return [app(RetryWhenLlmRateLimited::class)];
    }

    public function handle(WriteReportText $writeReportText, ProgressReportRepository $reports): void
    {
        $report = ProgressReport::query()->find($this->reportId);

        if ($report === null || $report->analysis !== null) {
            return;
        }

        try {
            $writeReportText->execute($report);
        } catch (InvalidLlmResponseException $exception) {
            $reports->markAnalysisFailed($report, $exception->getMessage());
        }
    }

    public function failed(Throwable $exception): void
    {
        $report = ProgressReport::query()->find($this->reportId);

        if ($report !== null) {
            app(ProgressReportRepository::class)->markAnalysisFailed($report, $exception->getMessage());
        }
    }
}
