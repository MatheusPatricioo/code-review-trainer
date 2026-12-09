<?php

declare(strict_types=1);

namespace App\Http\Controllers\Profile;

use App\Enums\SkillArea;
use App\Http\Controllers\Controller;
use App\Http\Presenters\Profile\ProfilePagePresenter;
use App\UseCases\Profile\BuildProfilePage;
use App\UseCases\Profile\TrainSkillArea;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The skill profile page (screen 10): radar, layers, highlights, area details and counters.
 */
final class ProfileController extends Controller
{
    public function show(Request $request, BuildProfilePage $buildProfilePage, ProfilePagePresenter $presenter): Response
    {
        $validated = $request->validate([
            'layer' => ['nullable', Rule::in([BuildProfilePage::LAYER_PLACEMENT, BuildProfilePage::LAYER_MONTH_AGO, BuildProfilePage::LAYER_DATE])],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $date = isset($validated['date']) ? CarbonImmutable::createFromFormat('Y-m-d', $validated['date']) : null;

        return Inertia::render('Profile/Show', $presenter->present(
            $buildProfilePage->execute($validated['layer'] ?? null, $date ?: null),
            $validated['layer'] ?? null,
            $validated['date'] ?? null,
        ));
    }

    public function trainArea(SkillArea $area, TrainSkillArea $trainSkillArea): RedirectResponse
    {
        abort_if($area->domains() === [], 404);

        $trainSkillArea->execute($area);

        return redirect()->route('pull-requests.index')->with('status', "Modo foco ligado: {$area->label()}.");
    }
}
