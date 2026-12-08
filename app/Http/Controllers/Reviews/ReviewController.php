<?php

declare(strict_types=1);

namespace App\Http\Controllers\Reviews;

use App\Enums\XpSource;
use App\Enums\ReviewStatus;
use App\Exceptions\ConceptQuestionAlreadyAnsweredException;
use App\Exceptions\DeepDiveStepNotAllowedException;
use App\Exceptions\PullRequestAlreadyReviewedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\AnswerConceptQuestionRequest;
use App\Http\Requests\SubmitReviewRequest;
use App\Jobs\AskFollowUpQuestionJob;
use App\Models\DeepDive;
use App\Models\FollowUpQuestion;
use App\Models\PullRequest;
use App\Models\Review;
use App\Repositories\DeepDiveRepository;
use App\Repositories\LevelChangeRepository;
use App\Repositories\LevelExamRepository;
use App\Repositories\XpTransactionRepository;
use App\UseCases\Reviews\AnswerConceptQuestion;
use App\UseCases\Reviews\AnswerFollowUpQuestion;
use App\UseCases\Reviews\EvaluateReviewAgain;
use App\UseCases\Reviews\SubmitDeepDive;
use App\UseCases\Reviews\SubmitReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

    public function submitDeepDive(Request $request, Review $review, SubmitDeepDive $submitDeepDive): RedirectResponse
    {
        $validated = $request->validate(['text' => ['required', 'string', 'max:8000']]);

        try {
            $submitDeepDive->execute($review, mb_scrub($validated['text'], 'UTF-8'));
        } catch (DeepDiveStepNotAllowedException) {
            // Sent in another tab: just show where the review is.
        }

        return redirect()->route('reviews.show', $review);
    }

    public function answerFollowUp(Request $request, FollowUpQuestion $followUpQuestion, AnswerFollowUpQuestion $answerFollowUpQuestion): RedirectResponse
    {
        $validated = $request->validate(['answer' => ['required', 'string', 'max:4000']]);

        try {
            $answerFollowUpQuestion->execute($followUpQuestion, mb_scrub($validated['answer'], 'UTF-8'));
        } catch (DeepDiveStepNotAllowedException) {
            // A second submit keeps the first answer.
        }

        return redirect()->route('reviews.show', $followUpQuestion->deepDive->review_id);
    }

    public function askFollowUpAgain(DeepDive $deepDive, DeepDiveRepository $deepDives): RedirectResponse
    {
        $deepDives->clearQuestionError($deepDive);
        AskFollowUpQuestionJob::dispatch($deepDive->id);

        return redirect()->route('reviews.show', $deepDive->review_id);
    }

    public function evaluateAgain(Review $review, EvaluateReviewAgain $evaluateReviewAgain): RedirectResponse
    {
        $evaluateReviewAgain->execute($review);

        return redirect()->route('reviews.show', $review);
    }

    public function show(Review $review, LevelChangeRepository $levelChanges, LevelExamRepository $exams, XpTransactionRepository $xpTransactions): View
    {
        $review->load(['pullRequest', 'conceptQuestion', 'comments', 'deepDive.followUpQuestions']);
        $isEvaluated = $review->status === ReviewStatus::Evaluated;

        return view('reviews.show', [
            'review' => $review,
            'pullRequest' => $review->pullRequest,
            'conceptQuestion' => $review->conceptQuestion,
            'levelChange' => $levelChanges->causedBy($review),
            'examAttempt' => $exams->attemptOf($review->pull_request_id),
            'xpTransaction' => $xpTransactions->of(XpSource::Review, $review->id),
            // The answer key only reaches the page after the evaluation; before it, only the consequence and the question.
            'answerKey' => $isEvaluated ? $review->pullRequest->answerKey() : null,
        ]);
    }
}
