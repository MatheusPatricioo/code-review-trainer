<?php

declare(strict_types=1);

namespace App\Http\Controllers\Reading;

use App\Data\ReadingQuestionDetails;
use App\Enums\ReadingExerciseType;
use App\Exceptions\ReadingExerciseAlreadyAnsweredException;
use App\Http\Controllers\Controller;
use App\Models\ReadingExercise;
use App\Repositories\ReadingExamRepository;
use App\Repositories\ReadingExerciseRepository;
use App\UseCases\Levels\ConcludeReadingExam;
use App\UseCases\Levels\FindReadingExamStatus;
use App\UseCases\Reading\AnswerReadingExercise;
use App\UseCases\Reading\EvaluateReadingExplanationAgain;
use App\UseCases\Reading\EvaluateReadingPromotion;
use App\UseCases\Reading\FindReadingExerciseForTraining;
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

    private const string WAITING_CONSTRUCT = 'reading_waiting_construct';

    // Ids of the attempts answered in the current warm-up ("Aquecer"); absent when there is no warm-up.
    private const string WARM_UP_ATTEMPTS = 'reading_warm_up_attempts';

    public function index(
        ReadingExerciseRepository $repository,
        FindReadingExerciseForTraining $findExercise,
        EvaluateReadingPromotion $evaluatePromotion,
        FindReadingExamStatus $findExamStatus,
        ReadingExamRepository $exams,
    ): View {
        return view('reading.index', [
            'summary' => $repository->scoreSummary(),
            'stage' => $findExercise->currentStage(),
            'types' => ReadingExerciseType::cases(),
            'promotion' => $evaluatePromotion->execute(),
            'criteria' => config('reading.promotion'),
            'passage' => $repository->latestPassage(),
            'examStatus' => $findExamStatus->execute(),
            'examInProgress' => $exams->inProgress(),
        ]);
    }

    public function store(Request $request, RequestReadingExercise $requestExercise): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['nullable', Rule::enum(ReadingExerciseType::class)],
            // The reinforcement of a failed reading exam asks for one construct.
            'construct' => ['nullable', Rule::in(array_keys(config('reading.constructs')))],
        ]);
        $type = isset($validated['type']) ? ReadingExerciseType::from($validated['type']) : null;
        $construct = $validated['construct'] ?? null;

        $exercise = $requestExercise->execute($type, $construct);

        if ($exercise !== null) {
            return redirect()->route('reading.show', $exercise);
        }

        $request->session()->put([self::WAITING_SINCE => now()->getTimestamp(), self::WAITING_TYPE => $type?->value, self::WAITING_CONSTRUCT => $construct]);

        return redirect()->route('reading.waiting');
    }

    public function waiting(Request $request, FindReadingExerciseForTraining $findExercise): View|RedirectResponse
    {
        $exercise = $findExercise->execute(
            ReadingExerciseType::tryFrom((string) $request->session()->get(self::WAITING_TYPE)),
            $request->session()->get(self::WAITING_CONSTRUCT),
        );

        if ($exercise !== null) {
            $request->session()->forget([self::WAITING_SINCE, self::WAITING_TYPE, self::WAITING_CONSTRUCT]);

            return redirect()->route('reading.show', $exercise);
        }

        $waitingSince = Carbon::createFromTimestamp((int) $request->session()->get(self::WAITING_SINCE, now()->getTimestamp()));

        if ($waitingSince->diffInMinutes(now()) >= (int) config('reading.on_demand_wait_minutes')) {
            $request->session()->forget([self::WAITING_SINCE, self::WAITING_TYPE, self::WAITING_CONSTRUCT]);

            return redirect()->route('reading.index')
                ->with('error', 'Nenhum exercício passou nas conferências a tempo. Tente de novo; os rejeitados ficam registrados no banco com o motivo.');
        }

        return view('reading.waiting');
    }

    public function warmUp(Request $request, RequestReadingExercise $requestExercise): RedirectResponse
    {
        $request->session()->put(self::WARM_UP_ATTEMPTS, []);

        return $this->store($request, $requestExercise);
    }

    public function show(Request $request, ReadingExercise $exercise, ReadingExamRepository $exams): View
    {
        $details = ReadingQuestionDetails::fromArray($exercise->question_details);

        return view('reading.show', [
            'exercise' => $exercise,
            // The lines the question points at (never the answer).
            'highlightedLines' => array_values(array_filter([$details->line, ...$details->candidateLines])),
            'warmUp' => $this->warmUpProgress($request),
            'readingExam' => $exams->attemptOf($exercise->id),
        ]);
    }

    public function answer(
        Request $request,
        ReadingExercise $exercise,
        AnswerReadingExercise $answerReadingExercise,
        ReadingExerciseRepository $repository,
        ReadingExamRepository $exams,
        ConcludeReadingExam $concludeReadingExam,
    ): RedirectResponse {
        $validated = $request->validate([
            'answer' => ['required', 'string', 'max:4000'],
            'duration_seconds' => ['nullable', 'integer', 'min:0', 'max:86400'],
        ]);

        $inWarmUp = $request->session()->has(self::WARM_UP_ATTEMPTS);
        $inExam = $exams->attemptOf($exercise->id) !== null;

        try {
            $attempt = $answerReadingExercise->execute(
                $exercise,
                mb_scrub($validated['answer'], 'UTF-8'),
                (int) ($validated['duration_seconds'] ?? 0),
                // After passing to dev_1, reading is always a warm-up: it no longer moves the reading level.
                // Exam answers do not move the stage or the passing criteria either.
                isWarmUp: $inWarmUp || $inExam || $repository->latestPassage() !== null,
            );
        } catch (ReadingExerciseAlreadyAnsweredException) {
            // A second submit (double click, back button) keeps the first answer.
            return redirect()->route('reading.show', $exercise);
        }

        if ($inExam) {
            $concludeReadingExam->execute($exercise);
        }

        if ($inWarmUp) {
            $this->recordWarmUpAnswer($request, $attempt->id);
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

    private function recordWarmUpAnswer(Request $request, int $attemptId): void
    {
        $answered = [...$request->session()->get(self::WARM_UP_ATTEMPTS, []), $attemptId];

        if (count($answered) < (int) config('reading.warm_up_size')) {
            $request->session()->put(self::WARM_UP_ATTEMPTS, $answered);

            return;
        }

        $request->session()->forget(self::WARM_UP_ATTEMPTS);
        $request->session()->flash('warm_up_finished', count($answered));
    }

    /**
     * @return array{answered: int, size: int}|null
     */
    private function warmUpProgress(Request $request): ?array
    {
        if (! $request->session()->has(self::WARM_UP_ATTEMPTS)) {
            return null;
        }

        return ['answered' => count($request->session()->get(self::WARM_UP_ATTEMPTS)), 'size' => (int) config('reading.warm_up_size')];
    }
}
