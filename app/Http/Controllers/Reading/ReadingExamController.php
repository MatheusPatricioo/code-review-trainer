<?php

declare(strict_types=1);

namespace App\Http\Controllers\Reading;

use App\Exceptions\LevelExamLockedException;
use App\Http\Controllers\Controller;
use App\Http\Presenters\Reading\ReadingExamPresenter;
use App\Models\ReadingExamAttempt;
use App\Repositories\ReadingExerciseRepository;
use App\UseCases\Levels\FillReadingExam;
use App\UseCases\Levels\StartReadingExam;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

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

    public function show(ReadingExamAttempt $attempt, FillReadingExam $fillReadingExam, ReadingExamPresenter $presenter): Response
    {
        if (! $attempt->isFinished()) {
            $fillReadingExam->execute($attempt);
        }

        return Inertia::render('Reading/Exam', $presenter->present($attempt));
    }
}
