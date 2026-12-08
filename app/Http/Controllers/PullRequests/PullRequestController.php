<?php

declare(strict_types=1);

namespace App\Http\Controllers\PullRequests;

use App\Enums\ReviewAction;
use App\Enums\Severity;
use App\Http\Controllers\Controller;
use App\Models\PullRequest;
use App\Repositories\PullRequestRepository;
use App\UseCases\PullRequests\FindPullRequestForTraining;
use App\UseCases\PullRequests\RequestPullRequestForTraining;
use App\UseCases\Teaching\FindPendingLesson;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

final class PullRequestController extends Controller
{
    private const string WAITING_SINCE = 'pull_request_waiting_since';

    public function index(PullRequestRepository $repository): View
    {
        return view('pull-requests.index', ['pullRequests' => $repository->latestWithReviews(30)]);
    }

    public function store(Request $request, RequestPullRequestForTraining $requestPullRequest, FindPendingLesson $findPendingLesson): RedirectResponse
    {
        // The lesson is mandatory: after a failed review, the next pull request comes only when the topic is mastered.
        $pendingLesson = $findPendingLesson->execute();

        if ($pendingLesson !== null) {
            return redirect()->route('lessons.show', $pendingLesson);
        }

        $pullRequest = $requestPullRequest->execute();

        if ($pullRequest !== null) {
            return redirect()->route('pull-requests.show', $pullRequest);
        }

        $request->session()->put(self::WAITING_SINCE, now()->getTimestamp());

        return redirect()->route('pull-requests.waiting');
    }

    public function waiting(Request $request, FindPullRequestForTraining $findPullRequest): View|RedirectResponse
    {
        $pullRequest = $findPullRequest->execute();

        if ($pullRequest !== null) {
            $request->session()->forget(self::WAITING_SINCE);

            return redirect()->route('pull-requests.show', $pullRequest);
        }

        $waitingSince = Carbon::createFromTimestamp((int) $request->session()->get(self::WAITING_SINCE, now()->getTimestamp()));

        if ($waitingSince->diffInMinutes(now()) >= (int) config('review.on_demand_wait_minutes')) {
            $request->session()->forget(self::WAITING_SINCE);

            return redirect()->route('pull-requests.index')
                ->with('error', 'Nenhum PR passou na validação a tempo. Tente gerar de novo; os rejeitados ficam registrados no banco.');
        }

        return view('pull-requests.waiting');
    }

    public function show(PullRequest $pullRequest): View|RedirectResponse
    {
        if ($pullRequest->review !== null) {
            return redirect()->route('reviews.show', $pullRequest->review);
        }

        // The answer key never reaches this page: only the pull request itself.
        return view('pull-requests.show', [
            'pullRequest' => $pullRequest,
            'severities' => Severity::cases(),
            'actions' => ReviewAction::cases(),
        ]);
    }
}
