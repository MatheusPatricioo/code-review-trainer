<?php

declare(strict_types=1);

namespace App\Http\Controllers\Levels;

use App\Exceptions\LevelExamLockedException;
use App\Http\Controllers\Controller;
use App\Models\LevelExamAttempt;
use App\Repositories\LevelExamRepository;
use App\Repositories\TrainingSettingsRepository;
use App\Services\Levels\ExamEvolutionCalculator;
use App\UseCases\Levels\FillLevelExam;
use App\UseCases\Levels\FindLevelExamStatus;
use App\UseCases\Levels\PromoteLevel;
use App\UseCases\Levels\StartLevelExam;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * The level exam (spec, section 8.3): start it, go through its pull requests with the usual review flow, see the result.
 */
final class LevelExamController extends Controller
{
    public function index(TrainingSettingsRepository $settings, LevelExamRepository $exams, FindLevelExamStatus $findStatus): View
    {
        $currentSettings = $settings->current();

        return view('level-exams.index', [
            'settings' => $currentSettings,
            'inProgress' => $exams->inProgress($currentSettings->track),
            'status' => $findStatus->execute(),
            'attempts' => $exams->latest(20),
            'size' => (int) config('training.exam.core_size') + (int) config('training.exam.adaptive_size'),
        ]);
    }

    public function store(StartLevelExam $startLevelExam): RedirectResponse
    {
        try {
            return redirect()->route('level-exams.show', $startLevelExam->execute());
        } catch (LevelExamLockedException) {
            return redirect()->route('level-exams.index')->with('error', 'A prova está travada até você dominar as aulas de reforço.');
        }
    }

    public function show(LevelExamAttempt $attempt, FillLevelExam $fillLevelExam, LevelExamRepository $exams, ExamEvolutionCalculator $evolution, PromoteLevel $promoteLevel): View
    {
        if (! $attempt->isFinished()) {
            $fillLevelExam->execute($attempt);
        }

        $attempt->load(['items.pullRequest.review', 'levelChange']);
        $finished = $exams->finished($attempt->track, $attempt->level);
        $points = $evolution->calculate(array_map(fn (LevelExamAttempt $finishedAttempt) => $finishedAttempt->grade(), $finished));
        $position = array_search($attempt->id, array_map(fn (LevelExamAttempt $finishedAttempt): int => $finishedAttempt->id, $finished), true);

        return view('level-exams.show', [
            'attempt' => $attempt,
            'nextItem' => $attempt->items->first(fn ($item): bool => $item->pullRequest?->review === null),
            'evolution' => $position === false ? null : $points[$position],
            'canPromote' => $promoteLevel->canPromoteWith($attempt),
            'minimums' => config('training.exam'),
        ]);
    }

    public function promote(LevelExamAttempt $attempt, PromoteLevel $promoteLevel): RedirectResponse
    {
        if (! $promoteLevel->canPromoteWith($attempt)) {
            return redirect()->route('level-exams.show', $attempt);
        }

        return redirect()->route('level-changes.show', $promoteLevel->execute($attempt));
    }
}
