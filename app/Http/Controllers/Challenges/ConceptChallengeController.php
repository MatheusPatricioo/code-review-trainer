<?php

declare(strict_types=1);

namespace App\Http\Controllers\Challenges;

use App\Enums\PullRequestStatus;
use App\Exceptions\ChallengeAlreadyAnsweredException;
use App\Http\Controllers\Controller;
use App\Http\Presenters\Challenges\ConceptChallengePresenter;
use App\Models\ConceptAnswer;
use App\Models\ConceptChallenge;
use App\UseCases\Challenges\AnswerConceptChallenge;
use App\UseCases\Challenges\AnswerWhyQuestion;
use App\UseCases\Challenges\EvaluateConceptAnswerAgain;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A concept or scenario challenge of the AI track: answer, the "why" question, the evaluation and the result.
 */
final class ConceptChallengeController extends Controller
{
    public function show(ConceptChallenge $challenge, ConceptChallengePresenter $presenter): Response
    {
        // Only a challenge the validator approved is ever answered.
        abort_unless($challenge->status === PullRequestStatus::Ready, 404);

        return Inertia::render('Challenges/Show', $presenter->present($challenge));
    }

    public function answer(Request $request, ConceptChallenge $challenge, AnswerConceptChallenge $answerChallenge): RedirectResponse
    {
        abort_unless($challenge->status === PullRequestStatus::Ready, 404);
        $validated = $request->validate(['answer' => ['required', 'string', 'max:8000']]);

        try {
            $answerChallenge->execute($challenge, mb_scrub($validated['answer'], 'UTF-8'));
        } catch (ChallengeAlreadyAnsweredException) {
            // Answered in another tab: the first answer stays.
        }

        return redirect()->route('challenges.show', $challenge);
    }

    public function answerWhy(Request $request, ConceptAnswer $answer, AnswerWhyQuestion $answerWhyQuestion): RedirectResponse
    {
        $validated = $request->validate(['why_answer' => ['required', 'string', 'max:4000']]);

        try {
            $answerWhyQuestion->execute($answer, mb_scrub($validated['why_answer'], 'UTF-8'));
        } catch (ChallengeAlreadyAnsweredException) {
            // Sent in another tab: the first answer stays.
        }

        return redirect()->route('challenges.show', $answer->concept_challenge_id);
    }

    public function evaluateAgain(ConceptAnswer $answer, EvaluateConceptAnswerAgain $evaluateAgain): RedirectResponse
    {
        $evaluateAgain->execute($answer);

        return redirect()->route('challenges.show', $answer->concept_challenge_id);
    }
}
