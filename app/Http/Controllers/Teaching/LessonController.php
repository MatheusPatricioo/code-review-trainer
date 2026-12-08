<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teaching;

use App\Enums\LessonRoundState;
use App\Exceptions\LessonNotNeededException;
use App\Exceptions\LessonStepNotAllowedException;
use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\Review;
use App\Repositories\ExerciseRepository;
use App\Repositories\MistakeSummaryRepository;
use App\UseCases\Teaching\EvaluateLessonRound;
use App\UseCases\Teaching\PrepareLessonRound;
use App\UseCases\Teaching\RequestFinalPullRequest;
use App\UseCases\Teaching\StartLesson;
use App\UseCases\Teaching\StartNextRound;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

final class LessonController extends Controller
{
    private const string FINAL_WAITING_SINCE = 'lesson_final_pull_request_waiting_since';

    public function start(Review $review, StartLesson $startLesson): RedirectResponse
    {
        try {
            $lesson = $startLesson->execute($review);
        } catch (LessonNotNeededException) {
            return redirect()->route('reviews.show', $review)->with('error', 'Este review foi aprovado: não há aula para ele.');
        }

        return redirect()->route('lessons.show', $lesson);
    }

    public function show(Lesson $lesson, MistakeSummaryRepository $summaries, ExerciseRepository $exercises, EvaluateLessonRound $evaluateRound): View
    {
        return view('lessons.show', [
            'lesson' => $lesson,
            'summary' => $summaries->forRound($lesson, $lesson->round),
            'readyExercises' => $exercises->readyCountForRound($lesson),
            'currentExercise' => $exercises->current($lesson),
            'roundState' => $evaluateRound->execute($lesson),
            'exercisesPerRound' => (int) config('teaching.exercises_per_round'),
        ]);
    }

    public function prepareAgain(Lesson $lesson, PrepareLessonRound $prepareRound): RedirectResponse
    {
        $prepareRound->execute($lesson);

        return redirect()->route('lessons.show', $lesson);
    }

    public function finalPullRequest(Request $request, Lesson $lesson, RequestFinalPullRequest $requestFinalPullRequest): RedirectResponse
    {
        try {
            $pullRequest = $requestFinalPullRequest->execute($lesson);
        } catch (LessonStepNotAllowedException) {
            return redirect()->route('lessons.show', $lesson)->with('error', 'O PR final vem depois de dominar os exercícios desta rodada.');
        }

        if ($pullRequest !== null) {
            return redirect()->route('pull-requests.show', $pullRequest);
        }

        $request->session()->put(self::FINAL_WAITING_SINCE, now()->getTimestamp());

        return redirect()->route('lessons.final-waiting', $lesson);
    }

    public function finalWaiting(Request $request, Lesson $lesson, RequestFinalPullRequest $requestFinalPullRequest): View|RedirectResponse
    {
        $pullRequest = $lesson->currentFinalPullRequest() ?? $requestFinalPullRequest->find($lesson);

        if ($pullRequest !== null) {
            $request->session()->forget(self::FINAL_WAITING_SINCE);

            return redirect()->route('pull-requests.show', $pullRequest);
        }

        $waitingSince = Carbon::createFromTimestamp((int) $request->session()->get(self::FINAL_WAITING_SINCE, now()->getTimestamp()));

        if ($waitingSince->diffInMinutes(now()) >= (int) config('review.on_demand_wait_minutes')) {
            $request->session()->forget(self::FINAL_WAITING_SINCE);

            return redirect()->route('lessons.show', $lesson)
                ->with('error', 'Nenhum PR final passou na validação a tempo. Tente de novo; os rejeitados ficam registrados no banco.');
        }

        return view('lessons.final-waiting', ['lesson' => $lesson]);
    }

    public function nextRound(Lesson $lesson, EvaluateLessonRound $evaluateRound, StartNextRound $startNextRound): RedirectResponse
    {
        if ($evaluateRound->execute($lesson) === LessonRoundState::NotMastered) {
            $startNextRound->execute($lesson);
        }

        return redirect()->route('lessons.show', $lesson);
    }
}
