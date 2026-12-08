<?php

declare(strict_types=1);

namespace App\Http\Controllers\Levels;

use App\Enums\PromotionCriterion;
use App\Http\Controllers\Controller;
use App\Models\LevelChange;
use App\Models\MistakeSummary;
use Illuminate\View\View;

/**
 * Promotion: what I mastered. Demotion: the reason, the topics to reinforce, the consolidated summary and what it takes to go back.
 */
final class LevelChangeController extends Controller
{
    public function show(LevelChange $levelChange): View
    {
        $summaryId = $levelChange->summary['consolidated_summary_id'] ?? null;

        return view('levels.change', [
            'change' => $levelChange,
            'consolidatedSummary' => $summaryId === null ? null : MistakeSummary::query()->find($summaryId),
            'criteria' => PromotionCriterion::cases(),
            'promotion' => config('training.promotion'),
        ]);
    }
}
