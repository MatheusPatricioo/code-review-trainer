<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\ReportPeriod;
use App\Models\ProgressReport;
use Carbon\CarbonImmutable;

final class ProgressReportRepository
{
    /**
     * @param  array<string, mixed>  $numbers
     */
    public function create(ReportPeriod $period, CarbonImmutable $start, CarbonImmutable $end, array $numbers): ProgressReport
    {
        return ProgressReport::query()->create([
            'period' => $period,
            'period_start' => $start,
            'period_end' => $end,
            'numbers' => $numbers,
        ]);
    }

    /**
     * @param  array<string, string>  $analysis
     */
    public function saveAnalysis(ProgressReport $report, array $analysis, string $writtenBy): void
    {
        $report->update(['analysis' => $analysis, 'analysis_error' => null, 'written_by' => $writtenBy]);
    }

    public function markAnalysisFailed(ProgressReport $report, string $reason): void
    {
        $report->update(['analysis_error' => $reason]);
    }

    public function clearAnalysisError(ProgressReport $report): void
    {
        $report->update(['analysis_error' => null]);
    }

    /**
     * @return list<ProgressReport>
     */
    public function latest(int $limit): array
    {
        return ProgressReport::query()->latest('id')->limit($limit)->get()->all();
    }
}
