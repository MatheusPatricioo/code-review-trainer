<?php

declare(strict_types=1);

namespace App\Http\Controllers\Placement;

use App\Data\TechnicalProfile;
use App\Enums\DeclaredLevel;
use App\Enums\Level;
use App\Enums\PlacementStatus;
use App\Http\Controllers\Controller;
use App\Models\PlacementTest;
use App\Repositories\PlacementQuestionRepository;
use App\Repositories\PlacementTestRepository;
use App\Repositories\TrainingSettingsRepository;
use App\UseCases\Placement\DeleteTechnicalLists;
use App\UseCases\Placement\RetryPlacementStep;
use App\UseCases\Placement\SaveTechnicalProfile;
use App\UseCases\Placement\SkipPlacement;
use App\UseCases\Placement\StartManualPlacement;
use App\UseCases\Placement\StartResumePlacement;
use App\UseCases\Placement\SubmitPlacementAnswers;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Placement (screen 9): resume upload or manual list, checking the technical list, the questions and the result.
 */
final class PlacementController extends Controller
{
    public function index(PlacementTestRepository $placements, TrainingSettingsRepository $settings): View
    {
        $track = $settings->current()->track;

        return view('placement.index', ['track' => $track, 'latest' => $placements->latest($track), 'levels' => Level::ofTrack($track)]);
    }

    public function uploadResume(Request $request, StartResumePlacement $startResumePlacement): RedirectResponse
    {
        $request->validate([
            'resume' => ['required', 'file', 'mimes:pdf,docx', 'max:'.(int) config('placement.resume.max_kilobytes')],
        ]);

        $test = $startResumePlacement->execute($request->file('resume'));

        return redirect()->route('placement.show', $test);
    }

    public function manual(StartManualPlacement $startManualPlacement): RedirectResponse
    {
        return redirect()->route('placement.show', $startManualPlacement->execute());
    }

    public function skip(Request $request, SkipPlacement $skipPlacement, TrainingSettingsRepository $settings): RedirectResponse
    {
        $levelsOfTrack = array_map(fn (Level $level): string => $level->value, Level::ofTrack($settings->current()->track));
        $validated = $request->validate(['level' => ['required', Rule::in($levelsOfTrack)]]);

        $skipPlacement->execute(Level::from($validated['level']));

        return redirect()->route('home')->with('status', 'Nivelamento pulado: o treino começa no nível escolhido.');
    }

    public function show(PlacementTest $placementTest, PlacementQuestionRepository $questions): View
    {
        $showsAnswerKeys = $placementTest->status === PlacementStatus::Completed;

        return view('placement.show', [
            'test' => $placementTest,
            'currentQuestions' => $placementTest->status === PlacementStatus::Answering ? $questions->ofRound($placementTest, $placementTest->current_round) : [],
            'evaluatedQuestions' => $questions->evaluated($placementTest),
            'showsAnswerKeys' => $showsAnswerKeys,
            'declaredLevels' => DeclaredLevel::cases(),
        ]);
    }

    public function saveTechnologies(Request $request, PlacementTest $placementTest, SaveTechnicalProfile $saveTechnicalProfile): RedirectResponse
    {
        abort_unless($placementTest->status === PlacementStatus::ReviewingTechnologies, 409);

        $validated = $request->validate([
            // The form sends blank rows to add technologies: only the filled rows count toward the limit.
            'technologies' => ['nullable', 'array', function (string $attribute, mixed $rows, Closure $fail): void {
                $maxTechnologies = (int) config('placement.max_technologies');
                $filledRows = array_filter((array) $rows, fn (mixed $row): bool => trim((string) ($row['name'] ?? '')) !== '');

                if (count($filledRows) > $maxTechnologies) {
                    $fail("A lista técnica aceita até {$maxTechnologies} tecnologias.");
                }
            }],
            'technologies.*.name' => ['nullable', 'string', 'max:60'],
            'technologies.*.years' => ['nullable', 'numeric', 'between:0,60'],
            'declared_level' => ['nullable', Rule::enum(DeclaredLevel::class)],
            'roles' => ['nullable', 'string', 'max:300'],
        ]);

        $technologies = array_values(array_filter(
            $validated['technologies'] ?? [],
            fn (array $technology): bool => trim((string) ($technology['name'] ?? '')) !== '',
        ));

        $saveTechnicalProfile->execute($placementTest, TechnicalProfile::fromArray([
            'technologies' => $technologies,
            'declared_level' => $validated['declared_level'] ?? null,
            'roles' => explode(',', (string) ($validated['roles'] ?? '')),
        ]));

        return redirect()->route('placement.show', $placementTest);
    }

    public function answer(Request $request, PlacementTest $placementTest, SubmitPlacementAnswers $submitAnswers): RedirectResponse
    {
        abort_unless($placementTest->status === PlacementStatus::Answering, 409);

        $validated = $request->validate([
            'answers' => ['required', 'array'],
            'answers.*' => ['required', 'string', 'max:5000'],
        ]);

        $submitAnswers->execute($placementTest, array_map(strval(...), $validated['answers']));

        return redirect()->route('placement.show', $placementTest);
    }

    public function retry(PlacementTest $placementTest, RetryPlacementStep $retryPlacementStep): RedirectResponse
    {
        $retryPlacementStep->execute($placementTest);

        return redirect()->route('placement.show', $placementTest);
    }

    public function deleteTechnicalLists(DeleteTechnicalLists $deleteTechnicalLists): RedirectResponse
    {
        $deleteTechnicalLists->execute();

        return redirect()->route('settings.edit')->with('status', 'Lista técnica do nivelamento apagada.');
    }
}
