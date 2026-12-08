<?php

declare(strict_types=1);

namespace App\Http\Controllers\Reading;

use App\Enums\ReadingExerciseType;
use App\Exceptions\ReadingExerciseAlreadyAnsweredException;
use App\Exceptions\ReadingPromotionNotAllowedException;
use App\Http\Controllers\Controller;
use App\Models\ReadingExercise;
use App\Repositories\ReadingExerciseRepository;
use App\UseCases\Reading\AnswerReadingExercise;
use App\UseCases\Reading\EvaluateReadingExplanationAgain;
use App\UseCases\Reading\EvaluateReadingPromotion;
use App\UseCases\Reading\FindReadingExerciseForTraining;
use App\UseCases\Reading\PassReadingLevel;
use App\UseCases\Reading\RequestReadingExercise;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class ReadingExerciseController extends Controller
{
    private const string WAITING_SINCE = 'reading_waiting_since';

    private const string WAITING_TYPE = 'reading_waiting_type';

    public function index(ReadingExerciseRepository $repository, FindReadingExerciseForTraining $findExercise, EvaluateReadingPromotion $evaluatePromotion): View
    {
        return view('reading.index', [
            'summary' => $repository->scoreSummary(),
            'stage' => $findExercise->currentStage(),
            'types' => ReadingExerciseType::cases(),
            'promotion' => $evaluatePromotion->execute(),
            'criteria' => config('reading.promotion'),
            'passage' => $repository->latestPassage(),
        ]);
    }

    public function pass(PassReadingLevel $passReadingLevel): RedirectResponse
    {
        try {
            $passReadingLevel->execute();
        } catch (ReadingPromotionNotAllowedException) {
            return redirect()->route('reading.index')->with('error', 'Os critérios para ir ao Dev 1 ainda não foram cumpridos.');
        }

        return redirect()->route('pull-requests.index');
    }

    public function store(Request $request, RequestReadingExercise $requestExercise): RedirectResponse
    {
        $validated = $request->validate(['type' => ['nullable', Rule::enum(ReadingExerciseType::class)]]);
        $type = isset($validated['type']) ? ReadingExerciseType::from($validated['type']) : null;

        $exercise = $requestExercise->execute($type);

        if ($exercise !== null) {
            return redirect()->route('reading.show', $exercise);
        }

        $request->session()->put([self::WAITING_SINCE => now()->getTimestamp(), self::WAITING_TYPE => $type?->value]);

        return redirect()->route('reading.waiting');
    }

    public function waiting(Request $request, FindReadingExerciseForTraining $findExercise): View|RedirectResponse
    {
        $exercise = $findExercise->execute(ReadingExerciseType::tryFrom((string) $request->session()->get(self::WAITING_TYPE)));

        if ($exercise !== null) {
            $request->session()->forget([self::WAITING_SINCE, self::WAITING_TYPE]);

            return redirect()->route('reading.show', $exercise);
        }

        $waitingSince = Carbon::createFromTimestamp((int) $request->session()->get(self::WAITING_SINCE, now()->getTimestamp()));

        if ($waitingSince->diffInMinutes(now()) >= (int) config('reading.on_demand_wait_minutes')) {
            $request->session()->forget([self::WAITING_SINCE, self::WAITING_TYPE]);

            return redirect()->route('reading.index')
                ->with('error', 'Nenhum exercício passou nas conferências a tempo. Tente de novo; os rejeitados ficam registrados no banco com o motivo.');
        }

        return view('reading.waiting');
    }

    public function show(ReadingExercise $exercise): View
    {
        return view('reading.show', ['exercise' => $exercise]);
    }

    public function answer(Request $request, ReadingExercise $exercise, AnswerReadingExercise $answerReadingExercise): RedirectResponse
    {
        $validated = $request->validate([
            'answer' => ['required', 'string', 'max:4000'],
            'duration_seconds' => ['nullable', 'integer', 'min:0', 'max:86400'],
        ]);

        try {
            $answerReadingExercise->execute($exercise, mb_scrub($validated['answer'], 'UTF-8'), (int) ($validated['duration_seconds'] ?? 0), isWarmUp: false);
        } catch (ReadingExerciseAlreadyAnsweredException) {
            // A second submit (double click, back button) keeps the first answer.
        }

        return redirect()->route('reading.show', $exercise);
    }

    public function evaluateAgain(ReadingExercise $exercise, EvaluateReadingExplanationAgain $evaluateAgain): RedirectResponse
    {
        if ($exercise->attempt !== null) {
            $evaluateAgain->execute($exercise->attempt);
        }

        return redirect()->route('reading.show', $exercise);
    }
}
