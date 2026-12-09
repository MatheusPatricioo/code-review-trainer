<?php

declare(strict_types=1);

namespace App\Http\Presenters\Progress;

use App\Enums\ReportPeriod;
use App\Models\ProgressReport;

/**
 * The props of the report pages (screen 8): the list, and one report with its text already rendered as safe HTML.
 */
final class ReportPresenter
{
    /**
     * @param  iterable<ProgressReport>  $reports
     * @return array<string, mixed>
     */
    public function index(iterable $reports): array
    {
        $rows = [];

        foreach ($reports as $report) {
            $rows[] = [
                'id' => $report->id,
                'url' => route('reports.show', $report),
                'period' => $report->period->label(),
                'start' => $report->period_start->format('d/m/Y'),
                'end' => $report->period_end->format('d/m/Y'),
                'pullRequests' => (int) ($report->numbers['reviews']['count'] ?? 0),
                'state' => $this->state($report),
            ];
        }

        return [
            'reports' => $rows,
            'periods' => array_map(fn (ReportPeriod $period): array => ['value' => $period->value, 'label' => $period->label()], ReportPeriod::cases()),
            'storeUrl' => route('reports.store'),
        ];
    }

    /**
     * @param  string  $html  the report as HTML, with any HTML written by the LLM already escaped
     * @return array<string, mixed>
     */
    public function show(ProgressReport $report, string $html): array
    {
        return [
            'title' => "{$report->period->label()} · {$report->period_start->format('d/m/Y')} a {$report->period_end->format('d/m/Y')}",
            'html' => $html,
            'state' => $this->state($report),
            'error' => $report->analysis === null ? $report->analysis_error : null,
            'urls' => [
                'markdown' => route('reports.markdown', $report),
                'pdf' => route('reports.pdf', $report),
                'index' => route('reports.index'),
                'writeAgain' => route('reports.write-again', $report),
            ],
        ];
    }

    /**
     * ready: the analysis text is written; writing: a job is writing it; failed: the last try gave up.
     */
    private function state(ProgressReport $report): string
    {
        return match (true) {
            $report->analysis !== null => 'ready',
            $report->analysis_error === null => 'writing',
            default => 'failed',
        };
    }
}
