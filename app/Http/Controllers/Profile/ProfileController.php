<?php

declare(strict_types=1);

namespace App\Http\Controllers\Profile;

use App\Enums\SkillArea;
use App\Http\Controllers\Controller;
use App\UseCases\Profile\BuildProfilePage;
use App\UseCases\Profile\FindXpBar;
use App\UseCases\Profile\PresentTitle;
use App\UseCases\Profile\TrainSkillArea;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The skill profile page (screen 10): radar, layers, highlights, area details and counters.
 */
final class ProfileController extends Controller
{
    public function show(Request $request, BuildProfilePage $buildProfilePage, PresentTitle $presentTitle, FindXpBar $findXpBar): View
    {
        $validated = $request->validate([
            'layer' => ['nullable', Rule::in([BuildProfilePage::LAYER_PLACEMENT, BuildProfilePage::LAYER_MONTH_AGO, BuildProfilePage::LAYER_DATE])],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $date = isset($validated['date']) ? CarbonImmutable::createFromFormat('Y-m-d', $validated['date']) : null;

        return view('profile.show', [
            'page' => $buildProfilePage->execute($validated['layer'] ?? null, $date ?: null),
            'title' => $presentTitle->execute(),
            'xpBar' => $findXpBar->execute(),
            'layer' => $validated['layer'] ?? null,
            'date' => $validated['date'] ?? null,
        ]);
    }

    public function trainArea(SkillArea $area, TrainSkillArea $trainSkillArea): RedirectResponse
    {
        abort_if($area->domains() === [], 404);

        $trainSkillArea->execute($area);

        return redirect()->route('pull-requests.index')->with('status', "Modo foco ligado: {$area->label()}.");
    }
}
