<?php

declare(strict_types=1);

namespace App\Http\Controllers\Reviews;

use App\Enums\ReviewStatus;
use App\Exceptions\ConceptQuestionAlreadyAnsweredException;
use App\Exceptions\PullRequestAlreadyReviewedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\AnswerConceptQuestionRequest;
use App\Http\Requests\SubmitReviewRequest;
use App\Models\PullRequest;
use App\Models\Review;
use App\Repositories\LevelChangeRepository;
use App\Repositories\LevelExamRepository;
use App\UseCases\Reviews\AnswerConceptQuestion;
use App\UseCases\Reviews\EvaluateReviewAgain;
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

    public function evaluateAgain(Review $review, EvaluateReviewAgain $evaluateReviewAgain): RedirectResponse
    {
        $evaluateReviewAgain->execute($review);

        return redirect()->route('reviews.show', $review);
    }

    public function show(Review $review, LevelChangeRepository $levelChanges, LevelExamRepository $exams): View
    {
        $review->load(['pullRequest', 'conceptQuestion', 'comments']);
        $isEvaluated = $review->status === ReviewStatus::Evaluated;

        return view('reviews.show', [
            'review' => $review,
            'pullRequest' => $review->pullRequest,
            'conceptQuestion' => $review->conceptQuestion,
            'levelChange' => $levelChanges->causedBy($review),
            'examAttempt' => $exams->attemptOf($review->pull_request_id),
            // The answer key only reaches the page after the evaluation; before it, only the consequence and the question.
            'answerKey' => $isEvaluated ? $review->pullRequest->answerKey() : null,
        ]);
    }
}
