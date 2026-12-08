<?php

declare(strict_types=1);

namespace App\Http\Controllers\PullRequests;

use App\Contracts\TopicSelector;
use App\Data\PullRequestTarget;
use App\Enums\Level;
use App\Enums\Track;
use App\Http\Controllers\Controller;
use App\Jobs\GeneratePullRequestJob;
use App\Models\PullRequest;
use App\Repositories\PullRequestRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final class PullRequestController extends Controller
{
    public function index(PullRequestRepository $repository): View
    {
        return view('pull-requests.index', ['pullRequests' => $repository->latestWithReviews(30)]);
    }

    public function store(TopicSelector $topicSelector): RedirectResponse
    {
        GeneratePullRequestJob::dispatch(new PullRequestTarget(
            Track::Main,
            Level::from((string) config('review.default_level')),
            $topicSelector->select(Track::Main),
            random_int(...config('review.difficulty_range')),
        ));

        return redirect()->route('pull-requests.index')
            ->with('status', 'Gerando um PR novo na fila (gera, valida e refaz se for rejeitado). Atualize a página em alguns instantes.');
    }

    public function show(PullRequest $pullRequest): View
    {
        $pullRequest->load('review');

        return view('pull-requests.show', [
            'pullRequest' => $pullRequest,
            'review' => $pullRequest->review,
            // The answer key only reaches the page after the review is submitted.
            'answerKey' => $pullRequest->isReviewed() ? $pullRequest->answerKey() : null,
        ]);
    }
}
