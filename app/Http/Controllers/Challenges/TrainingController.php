<?php

declare(strict_types=1);

namespace App\Http\Controllers\Challenges;

use App\Enums\TrainingFormat;
use App\Http\Controllers\Controller;
use App\Http\Controllers\PullRequests\PullRequestController;
use App\UseCases\Challenges\FindConceptChallengeForTraining;
use App\UseCases\Challenges\RequestNextTrainingItem;
use App\UseCases\Teaching\FindPendingLesson;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Próximo" (spec, section 4.2): the next item of the active track. The main track always gets a pull request; the AI
 * track draws a concept, a scenario or a pull request by the proportions of my level.
 */
final class TrainingController extends Controller
{
    private const string WAITING_SINCE = 'challenge_waiting_since';

    private const string WAITING_FORMAT = 'challenge_waiting_format';

    public function next(Request $request, RequestNextTrainingItem $requestNextItem, FindPendingLesson $findPendingLesson): RedirectResponse
    {
        // The lesson is mandatory: after a failed review, the next item comes only when the topic is mastered.
        $pendingLesson = $findPendingLesson->execute();

        if ($pendingLesson !== null) {
            return redirect()->route('lessons.show', $pendingLesson);
        }

        $item = $requestNextItem->execute();

        if ($item->pullRequest !== null) {
            return redirect()->route('pull-requests.show', $item->pullRequest);
        }

        if ($item->challenge !== null) {
            return redirect()->route('challenges.show', $item->challenge);
        }

        if ($item->format === TrainingFormat::PullRequest) {
            $request->session()->put(PullRequestController::WAITING_SINCE, now()->getTimestamp());
            $request->session()->forget(PullRequestController::WAITING_TOPIC);

            return redirect()->route('pull-requests.waiting');
        }

        $request->session()->put(self::WAITING_SINCE, now()->getTimestamp());
        $request->session()->put(self::WAITING_FORMAT, $item->format->value);

        return redirect()->route('challenges.waiting');
    }

    public function waiting(Request $request, FindConceptChallengeForTraining $findChallenge): Response|RedirectResponse
    {
        $challengeType = TrainingFormat::tryFrom((string) $request->session()->get(self::WAITING_FORMAT))?->challengeType();

        if ($challengeType === null) {
            return redirect()->route('home');
        }

        $challenge = $findChallenge->execute($challengeType);

        if ($challenge !== null) {
            $request->session()->forget([self::WAITING_SINCE, self::WAITING_FORMAT]);

            return redirect()->route('challenges.show', $challenge);
        }

        $waitingSince = Carbon::createFromTimestamp((int) $request->session()->get(self::WAITING_SINCE, now()->getTimestamp()));

        if ($waitingSince->diffInMinutes(now()) >= (int) config('review.on_demand_wait_minutes')) {
            $request->session()->forget([self::WAITING_SINCE, self::WAITING_FORMAT]);

            return redirect()->route('home')
                ->with('error', 'Nenhum desafio passou na validação a tempo. Tente de novo; os rejeitados ficam registrados no banco.');
        }

        return Inertia::render('Challenges/Waiting', ['type' => $challengeType->label()]);
    }
}
