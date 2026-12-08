<?php

declare(strict_types=1);

namespace App\Http\Controllers\Reading;

use App\Exceptions\LevelExamLockedException;
use App\Http\Controllers\Controller;
use App\Models\ReadingExamAttempt;
use App\Repositories\ReadingExerciseRepository;
use App\UseCases\Levels\FillReadingExam;
use App\UseCases\Levels\StartReadingExam;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * The reading level exam (feature 7): it replaces the provisional "Ir para o Dev 1" button.
 */
final class ReadingExamController extends Controller
{
    public function store(StartReadingExam $startReadingExam, ReadingExerciseRepository $exercises): RedirectResponse
    {
        if ($exercises->latestPassage() !== null) {
            return redirect()->route('reading.index');
        }

        try {
            return redirect()->route('reading.exams.show', $startReadingExam->execute());
        } catch (LevelExamLockedException) {
            return redirect()->route('reading.index')->with('error', 'A prova de leitura está travada até o reforço ser feito.');
        }
    }

    public function show(ReadingExamAttempt $attempt, FillReadingExam $fillReadingExam): View
    {
        if (! $attempt->isFinished()) {
            $fillReadingExam->execute($attempt);
        }

        $attempt->load('items.exercise.attempt');

        return view('reading.exam', [
            'attempt' => $attempt,
            'nextItem' => $attempt->items->first(fn ($item): bool => $item->exercise?->attempt === null),
            'minimums' => config('reading.exam'),
        ]);
    }
}
