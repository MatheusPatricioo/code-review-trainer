<?php

declare(strict_types=1);

namespace App\Http\Controllers\Git;

use App\Exceptions\AuthorSolutionNotFoundException;
use App\Exceptions\ExerciseNotAnswerableException;
use App\Exceptions\GitHostingException;
use App\Http\Controllers\Controller;
use App\Models\Exercise;
use App\Repositories\TrainingSettingsRepository;
use App\UseCases\Git\PrepareExerciseInGit;
use App\UseCases\Git\SubmitAuthorSolution;
use Illuminate\Http\RedirectResponse;

/**
 * Spec 3.2.1: a code exercise answered with a pull request of mine in the training repository.
 */
final class GitExerciseController extends Controller
{
    public function prepare(Exercise $exercise, PrepareExerciseInGit $prepare, TrainingSettingsRepository $settings): RedirectResponse
    {
        abort_unless($settings->current()->git_enabled && $exercise->canMoveToGit(), 404);

        try {
            $prepare->execute($exercise);
        } catch (GitHostingException $exception) {
            return back()->withErrors(['git' => 'Não deu para preparar a branch: '.$exception->getMessage()]);
        }

        return redirect()->route('exercises.show', $exercise);
    }

    public function submit(Exercise $exercise, SubmitAuthorSolution $submit, TrainingSettingsRepository $settings): RedirectResponse
    {
        abort_unless($settings->current()->git_enabled && $exercise->git_branch !== null, 404);

        try {
            $submit->execute($exercise);
        } catch (AuthorSolutionNotFoundException $exception) {
            return back()->withErrors(['git' => $exception->getMessage()]);
        } catch (GitHostingException $exception) {
            return back()->withErrors(['git' => 'Não deu para buscar o seu PR: '.$exception->getMessage()]);
        } catch (ExerciseNotAnswerableException) {
            // A second submit (double click) keeps the one being corrected.
        }

        return redirect()->route('exercises.show', $exercise);
    }
}
