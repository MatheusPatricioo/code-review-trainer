<?php

declare(strict_types=1);

namespace App\Http\Controllers\Progress;

use App\Enums\ReportPeriod;
use App\Http\Controllers\Controller;
use App\Http\Presenters\Progress\ReportPresenter;
use App\Jobs\WriteReportTextJob;
use App\Models\ProgressReport;
use App\Repositories\ProgressReportRepository;
use App\Services\Progress\ProgressReportMarkdown;
use App\UseCases\Progress\GenerateProgressReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

/**
 * Reports (spec, section 8.2 and screen 8): the list, one report, generating one now and the Markdown and PDF exports.
 */
final class ReportController extends Controller
{
    public function __construct(private readonly ProgressReportMarkdown $markdown) {}

    public function index(ProgressReportRepository $reports, ReportPresenter $presenter): InertiaResponse
    {
        return Inertia::render('Reports/Index', $presenter->index($reports->latest(50)));
    }

    public function store(Request $request, GenerateProgressReport $generateProgressReport): RedirectResponse
    {
        $validated = $request->validate(['period' => ['required', Rule::enum(ReportPeriod::class)]]);

        $report = $generateProgressReport->execute(ReportPeriod::from($validated['period']));

        return redirect()->route('reports.show', $report);
    }

    public function show(ProgressReport $report, ReportPresenter $presenter): InertiaResponse
    {
        return Inertia::render('Reports/Show', $presenter->show($report, $this->html($report)));
    }

    public function writeAgain(ProgressReport $report, ProgressReportRepository $reports): RedirectResponse
    {
        if ($report->analysis === null && $report->analysis_error !== null) {
            $reports->clearAnalysisError($report);
            WriteReportTextJob::dispatch($report->id);
        }

        return redirect()->route('reports.show', $report);
    }

    public function markdown(ProgressReport $report): Response
    {
        return response($this->markdownOf($report), 200, [
            'Content-Type' => 'text/markdown; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$this->fileName($report).'.md"',
        ]);
    }

    public function pdf(ProgressReport $report): Response
    {
        return Pdf::loadView('reports.pdf', ['html' => $this->html($report)])->download($this->fileName($report).'.pdf');
    }

    private function markdownOf(ProgressReport $report): string
    {
        return $this->markdown->render($report->period, $report->numbers, $report->analysis);
    }

    /**
     * The analysis comes from an LLM: any HTML in it is escaped, never rendered.
     */
    private function html(ProgressReport $report): string
    {
        return Str::markdown($this->markdownOf($report), ['html_input' => 'escape', 'allow_unsafe_links' => false]);
    }

    private function fileName(ProgressReport $report): string
    {
        return "relatorio-{$report->period->value}-{$report->period_end->format('Y-m-d')}";
    }
}
