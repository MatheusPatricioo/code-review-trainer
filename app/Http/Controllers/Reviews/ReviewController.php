<?php

declare(strict_types=1);

namespace App\Http\Controllers\Reviews;

use App\Exceptions\ConceptQuestionAlreadyAnsweredException;
use App\Exceptions\PullRequestAlreadyReviewedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\AnswerConceptQuestionRequest;
use App\Http\Requests\SubmitReviewRequest;
use App\Models\PullRequest;
use App\Models\Review;
use App\UseCases\Reviews\AnswerConceptQuestion;
use App\UseCases\Reviews\SubmitReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final class ReviewController extends Controller
{
    public function store(SubmitReviewRequest $request, PullRequest $pullRequest, SubmitReview $submitReview): RedirectResponse
    {
        try {
            $review = $submitReview->execute($pullRequest, $request->submission());
        } catch (PullRequestAlreadyReviewedException) {
            return redirect()->route('pull-requests.show', $pullRequest);
        }

        return redirect()->route('reviews.show', $review);
    }

    public function answerConceptQuestion(AnswerConceptQuestionRequest $request, Review $review, AnswerConceptQuestion $answerConceptQuestion): RedirectResponse
    {
        try {
            $answerConceptQuestion->execute($review, $request->answer());
        } catch (ConceptQuestionAlreadyAnsweredException) {
            // Answered in another tab: just show where the review is.
        }

        return redirect()->route('reviews.show', $review);
    }

    public function show(Review $review): View
    {
        $review->load(['pullRequest', 'conceptQuestion']);

        // Before the evaluation, the page only shows the consequence and the question: never the answer key.
        return view('reviews.show', [
            'review' => $review,
            'pullRequest' => $review->pullRequest,
            'conceptQuestion' => $review->conceptQuestion,
        ]);
    }
}
