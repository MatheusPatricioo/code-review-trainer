<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teaching;

use App\Exceptions\LessonNotNeededException;
use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\Review;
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

    public function show(Lesson $lesson): View
    {
        return view('lessons.show', ['lesson' => $lesson]);
    }
}
