<?php

declare(strict_types=1);

namespace App\Http\Controllers\PullRequests;

use App\Exceptions\ExerciseGenerationFailedException;
use App\Exceptions\InvalidLlmResponseException;
use App\Exceptions\LlmConfigurationException;
use App\Exceptions\LlmRequestFailedException;
use App\Http\Controllers\Controller;
use App\Models\PullRequest;
use App\Repositories\PullRequestRepository;
use App\UseCases\PullRequests\GeneratePullRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final class PullRequestController extends Controller
{
    public function index(PullRequestRepository $repository): View
    {
        return view('pull-requests.index', ['pullRequests' => $repository->latestWithReviews(30)]);
    }

    public function store(GeneratePullRequest $generatePullRequest): RedirectResponse
    {
        try {
            $pullRequest = $generatePullRequest->execute();
        } catch (ExerciseGenerationFailedException|InvalidLlmResponseException|LlmRequestFailedException|LlmConfigurationException $exception) {
            return redirect()->route('pull-requests.index')->with('error', $exception->getMessage());
        }

        return redirect()->route('pull-requests.show', $pullRequest);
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
