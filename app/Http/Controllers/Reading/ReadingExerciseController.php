<?php

declare(strict_types=1);

namespace App\Http\Controllers\Reading;

use App\Exceptions\ExerciseGenerationFailedException;
use App\Exceptions\InvalidLlmResponseException;
use App\Exceptions\LlmConfigurationException;
use App\Exceptions\LlmRequestFailedException;
use App\Http\Controllers\Controller;
use App\Models\ReadingExercise;
use App\Repositories\ReadingExerciseRepository;
use App\UseCases\Reading\AnswerReadingExercise;
use App\UseCases\Reading\GenerateReadingExercise;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class ReadingExerciseController extends Controller
{
    public function index(ReadingExerciseRepository $repository): View
    {
        return view('reading.index', ['summary' => $repository->scoreSummary()]);
    }

    public function store(GenerateReadingExercise $generateReadingExercise): RedirectResponse
    {
        try {
            $exercise = $generateReadingExercise->execute();
        } catch (ExerciseGenerationFailedException|InvalidLlmResponseException|LlmRequestFailedException|LlmConfigurationException $exception) {
            return redirect()->route('reading.index')->with('error', $exception->getMessage());
        }

        return redirect()->route('reading.show', $exercise);
    }

    public function show(ReadingExercise $exercise): View
    {
        return view('reading.show', ['exercise' => $exercise]);
    }

    public function answer(Request $request, ReadingExercise $exercise, AnswerReadingExercise $answerReadingExercise): RedirectResponse
    {
        $validated = $request->validate(['answer' => ['required', 'string', 'max:2000']]);

        if (! $exercise->isAnswered()) {
            $answerReadingExercise->execute($exercise, mb_scrub($validated['answer'], 'UTF-8'));
        }

        return redirect()->route('reading.show', $exercise);
    }
}
