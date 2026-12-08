<?php

declare(strict_types=1);

namespace App\Http\Controllers\Audit;

use App\Http\Controllers\Controller;
use App\Repositories\EvaluationAuditRepository;
use App\Services\Audit\HumanAuditSampleWriter;
use App\UseCases\Audit\BuildAuditOverview;
use App\UseCases\Audit\ImportHumanAudits;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Audit of the tool itself (spec, section 8.9): agreement, divergences and the human calibration.
 */
final class AuditController extends Controller
{
    public function index(BuildAuditOverview $buildAuditOverview): View
    {
        return view('audits.index', ['overview' => $buildAuditOverview->execute()]);
    }

    public function export(Request $request, EvaluationAuditRepository $audits, HumanAuditSampleWriter $writer): Response
    {
        $validated = $request->validate(['sample' => ['nullable', 'integer', 'between:1,100']]);

        return response($writer->write($audits->randomEvaluatedReviews((int) ($validated['sample'] ?? 10))), 200, [
            'Content-Type' => 'text/markdown; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="amostra-auditoria-'.now()->format('Y-m-d').'.md"',
        ]);
    }

    public function import(Request $request, ImportHumanAudits $importHumanAudits): RedirectResponse
    {
        $validated = $request->validate(['markdown' => ['required', 'string', 'max:2000000']]);

        $imported = $importHumanAudits->execute($validated['markdown']);

        return redirect()->route('audits.index')->with('status', "{$imported} nota(s) humana(s) importada(s).");
    }
}
