<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teaching;

use App\Data\ExerciseCheckResult;
use App\Enums\ExerciseAnswerStatus;
use App\Enums\ExerciseFormat;
use App\Exceptions\ExerciseNotAnswerableException;
use App\Http\Controllers\Controller;
use App\Http\Presenters\Git\GitExercisePresenter;
use App\Http\Presenters\Teaching\ExercisePresenter;
use App\Jobs\EvaluateExerciseAnswerJob;
use App\Models\Exercise;
use App\Repositories\ExerciseRepository;
use App\Repositories\TrainingSettingsRepository;
use App\Services\Teaching\GapLines;
use App\UseCases\Teaching\AnswerBlocksExercise;
use App\UseCases\Teaching\AnswerExercise;
use App\UseCases\Teaching\ChooseExerciseFormat;
use App\UseCases\Teaching\OpenExerciseHelp;
use App\UseCases\Teaching\RunExerciseCheck;
use App\UseCases\Teaching\TakeEasierExerciseFormat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ExerciseController extends Controller
{
    private const string CHECK_RESULT = 'exercise_check_result';

    public function show(Request $request, Exercise $exercise, ExerciseRepository $exercises, ExercisePresenter $presenter, ChooseExerciseFormat $chooseFormat, GitExercisePresenter $gitPresenter, TrainingSettingsRepository $settings): Response|RedirectResponse
    {
        $current = $exercises->current($exercise->lesson);

        // One exercise at a time: a later one opens only when the earlier ones are over.
        if (! $exercise->isOver() && ($current === null || ! $current->is($exercise))) {
            return redirect()->route('lessons.show', $exercise->lesson);
        }

        $chooseFormat->execute($exercise);
        $checkResult = $request->session()->get(self::CHECK_RESULT);

        $checkedAnswer = $request->old('answer');

        return Inertia::render('Teaching/Exercise', [
            ...$presenter->present(
                $exercise,
                is_array($checkResult) ? ExerciseCheckResult::fromArray($checkResult) : null,
                is_string($checkedAnswer) ? $checkedAnswer : null,
            ),
            'git' => $gitPresenter->present($exercise, $settings->current()),
        ]);
    }

    public function check(Request $request, Exercise $exercise, RunExerciseCheck $runCheck, GapLines $gaps): RedirectResponse
    {
        $answer = $this->writtenAnswer($request, $exercise, $gaps);
        $result = $runCheck->execute($exercise, $answer);

        return redirect()->route('exercises.show', $exercise)
            ->withInput(['answer' => $answer])
            ->with(self::CHECK_RESULT, $result->toArray());
    }

    public function answer(Request $request, Exercise $exercise, AnswerExercise $answerExercise, AnswerBlocksExercise $answerBlocks, GapLines $gaps): RedirectResponse
    {
        try {
            if ($exercise->format === ExerciseFormat::Blocks) {
                $validated = $request->validate(['blocks' => ['required', 'array', 'max:50'], 'blocks.*' => ['integer', 'distinct', 'min:0']]);
                $answerBlocks->execute($exercise, array_map(intval(...), array_values($validated['blocks'])));
            } else {
                $answerExercise->execute($exercise, $this->writtenAnswer($request, $exercise, $gaps));
            }
        } catch (ExerciseNotAnswerableException) {
            // A second submit (double click, back button) or an exercise already over keeps what is there.
        }

        return redirect()->route('exercises.show', $exercise);
    }

    /**
     * The code (or text) I wrote: in the gaps format, my lines put into the solution, checked as usual from there.
     */
    private function writtenAnswer(Request $request, Exercise $exercise, GapLines $gaps): string
    {
        if ($exercise->format !== ExerciseFormat::Gaps) {
            return mb_scrub($request->validate(['answer' => ['required', 'string', 'max:20000']])['answer'], 'UTF-8');
        }

        $gapCount = count((array) $exercise->gap_lines);
        $validated = $request->validate(
            ['gaps' => ['required', 'array', "size:{$gapCount}"], 'gaps.*' => ['required', 'string', 'max:500']],
            ['gaps.*.required' => 'Preencha todas as linhas em branco.'],
        );

        return $gaps->fill((string) $exercise->solution, (array) $exercise->gap_lines, array_map(fn (string $line): string => mb_scrub($line, 'UTF-8'), array_values($validated['gaps'])));
    }

    public function help(Exercise $exercise, OpenExerciseHelp $openHelp): RedirectResponse
    {
        $openHelp->execute($exercise);

        return redirect()->route('exercises.show', $exercise);
    }

    public function easierFormat(Exercise $exercise, TakeEasierExerciseFormat $takeEasier): RedirectResponse
    {
        $takeEasier->execute($exercise);

        return redirect()->route('exercises.show', $exercise);
    }

    public function evaluateAgain(Exercise $exercise, ExerciseRepository $exercises): RedirectResponse
    {
        if ($exercise->answer_status === ExerciseAnswerStatus::EvaluationFailed) {
            $exercises->markEvaluating($exercise);
            EvaluateExerciseAnswerJob::dispatch($exercise->id);
        }

        return redirect()->route('exercises.show', $exercise);
    }
}
