<?php

declare(strict_types=1);

namespace App\Http\Controllers\Git;

use App\Enums\Confidence;
use App\Enums\PullRequestStatus;
use App\Exceptions\GitHostingException;
use App\Exceptions\PullRequestAlreadyReviewedException;
use App\Http\Controllers\Controller;
use App\Models\PullRequest;
use App\Repositories\TrainingSettingsRepository;
use App\UseCases\Git\FetchReviewFromGit;
use App\UseCases\Git\PublishPullRequestToGit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class GitPullRequestController extends Controller
{
    public function publish(PullRequest $pullRequest, PublishPullRequestToGit $publish, TrainingSettingsRepository $settings): RedirectResponse
    {
        abort_unless($settings->current()->git_enabled && $pullRequest->status === PullRequestStatus::Ready && $pullRequest->review === null, 404);

        try {
            $publish->execute($pullRequest);
        } catch (GitHostingException $exception) {
            return back()->withErrors(['git' => 'Não deu para abrir o PR no repositório de treino: '.$exception->getMessage()]);
        }

        return redirect()->route('pull-requests.show', $pullRequest);
    }

    /**
     * "Já revisei, buscar review". The fields have their own names: the review form of the same page has the same two.
     */
    public function fetchReview(Request $request, PullRequest $pullRequest, FetchReviewFromGit $fetchReview, TrainingSettingsRepository $settings): RedirectResponse
    {
        abort_unless($settings->current()->git_enabled && $pullRequest->git_number !== null, 404);

        $validated = $request->validate([
            'git_self_explanation' => ['required', 'string', 'max:500'],
            'git_confidence' => ['required', Rule::enum(Confidence::class)],
        ], attributes: ['git_self_explanation' => 'explicação', 'git_confidence' => 'confiança']);

        try {
            $review = $fetchReview->execute($pullRequest, mb_scrub(trim($validated['git_self_explanation']), 'UTF-8'), Confidence::from($validated['git_confidence']));
        } catch (PullRequestAlreadyReviewedException) {
            // Fetched in another tab: the page leads to the review.
            return redirect()->route('pull-requests.show', $pullRequest);
        } catch (GitHostingException $exception) {
            return back()->withErrors(['git' => 'Não deu para buscar o review: '.$exception->getMessage()]);
        }

        return $review === null
            ? back()->withErrors(['git' => 'Ainda não há um review enviado neste PR. Um review pendente só conta depois de enviado.'])
            : redirect()->route('reviews.show', $review);
    }
}
