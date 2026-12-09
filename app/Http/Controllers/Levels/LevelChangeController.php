<?php

declare(strict_types=1);

namespace App\Http\Controllers\Levels;

use App\Http\Controllers\Controller;
use App\Http\Presenters\Levels\LevelChangePresenter;
use App\Models\LevelChange;
use App\Models\MistakeSummary;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Promotion: what I mastered. Demotion: the reason, the topics to reinforce, the consolidated summary and what it takes to go back.
 */
final class LevelChangeController extends Controller
{
    public function show(LevelChange $levelChange, LevelChangePresenter $presenter): Response
    {
        $summaryId = $levelChange->summary['consolidated_summary_id'] ?? null;
        $consolidatedSummary = $summaryId === null ? null : MistakeSummary::query()->find($summaryId);

        return Inertia::render('Levels/LevelChange', $presenter->present($levelChange, $consolidatedSummary));
    }
}
