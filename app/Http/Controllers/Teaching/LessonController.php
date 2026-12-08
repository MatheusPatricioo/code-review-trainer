<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teaching;

use App\Exceptions\LessonNotNeededException;
use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\Review;
use App\Repositories\ExerciseRepository;
use App\Repositories\MistakeSummaryRepository;
use App\UseCases\Teaching\PrepareLessonRound;
use App\UseCases\Teaching\StartLesson;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final class LessonController extends Controller
{
    public function start(Review $review, StartLesson $startLesson): RedirectResponse
    {
        try {
            $lesson = $startLesson->execute($review);
        } catch (LessonNotNeededException) {
            return redirect()->route('reviews.show', $review)->with('error', 'Este review foi aprovado: não há aula para ele.');
        }

        return redirect()->route('lessons.show', $lesson);
    }

    public function show(Lesson $lesson, MistakeSummaryRepository $summaries, ExerciseRepository $exercises): View
    {
        return view('lessons.show', [
            'lesson' => $lesson,
            'summary' => $summaries->forRound($lesson, $lesson->round),
            'readyExercises' => $exercises->readyCountForRound($lesson),
            'currentExercise' => $exercises->current($lesson),
            'exercisesPerRound' => (int) config('teaching.exercises_per_round'),
        ]);
    }

    public function prepareAgain(Lesson $lesson, PrepareLessonRound $prepareRound): RedirectResponse
    {
        $prepareRound->execute($lesson);

        return redirect()->route('lessons.show', $lesson);
    }
}
