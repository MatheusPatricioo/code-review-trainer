<?php

declare(strict_types=1);

namespace App\Http\Controllers\Reviews;

use App\Exceptions\InvalidLlmResponseException;
use App\Exceptions\LlmConfigurationException;
use App\Exceptions\LlmRequestFailedException;
use App\Exceptions\PullRequestAlreadyReviewedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitReviewRequest;
use App\Models\PullRequest;
use App\UseCases\Reviews\SubmitReview;
use Illuminate\Http\RedirectResponse;

final class ReviewController extends Controller
{
    public function store(SubmitReviewRequest $request, PullRequest $pullRequest, SubmitReview $submitReview): RedirectResponse
    {
        try {
            $submitReview->execute($pullRequest, $request->comments(), $request->verdict());
        } catch (PullRequestAlreadyReviewedException) {
            return redirect()->route('pull-requests.show', $pullRequest);
        } catch (InvalidLlmResponseException|LlmRequestFailedException|LlmConfigurationException $exception) {
            return back()->withInput()->with('error', 'Não foi possível avaliar o review agora: '.$exception->getMessage());
        }

        return redirect()->route('pull-requests.show', $pullRequest);
    }
}
