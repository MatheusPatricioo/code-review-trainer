<?php

declare(strict_types=1);

namespace App\Http\Presenters\Reviews;

use App\Data\AcceptableAlternative;
use App\Data\AnswerKey;
use App\Data\AnswerKeyIssue;
use App\Data\Distractor;
use App\Enums\Confidence;
use App\Enums\CommentResult;
use App\Enums\ReviewAction;
use App\Enums\ReviewStatus;
use App\Enums\XpSource;
use App\Http\Presenters\PullRequests\PullRequestPresenter;
use App\Models\FollowUpQuestion;
use App\Models\RealBugSource;
use App\Models\Review;
use App\Models\ReviewComment;
use App\Repositories\LevelChangeRepository;
use App\Repositories\LevelExamRepository;
use App\Repositories\XpTransactionRepository;
use App\Services\Reviews\DurationLabel;
use App\Services\Reviews\VerdictJudge;

/**
 * The props of the review page. The answer key only goes in after the evaluation; before it, only the consequence
 * and the step I am on (concept question, deep dive, follow-up questions or the evaluation itself).
 */
final class ReviewPagePresenter
{
    public function __construct(
        private readonly PullRequestPresenter $pullRequests,
        private readonly LevelChangeRepository $levelChanges,
        private readonly LevelExamRepository $exams,
        private readonly XpTransactionRepository $xpTransactions,
        private readonly VerdictJudge $verdictJudge,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function present(Review $review): array
    {
        $review->load(['pullRequest', 'conceptQuestion', 'comments', 'deepDive.followUpQuestions']);

        return [
            // At the top, so the page can tell which step props come with it.
            'status' => $review->status->value,
            'review' => [
                'id' => $review->id,
                'actionLabel' => $review->action->label(),
                'consequence' => $review->consequence,
                // The story is green when the action was right and red when it was wrong (a bug that reached production...).
                'consequenceTone' => $this->verdictJudge->isCorrect($review->action, $review->pullRequest->answerKey()) ? 'success' : 'danger',
            ],
            'pullRequest' => [
                'id' => $review->pullRequest->id,
                'title' => $review->pullRequest->title,
                'language' => $review->pullRequest->language,
                // Hidden on the pull request page, shown once the review is sent (feature 13).
                'domain' => $review->pullRequest->domain,
                'topic' => $review->pullRequest->topic,
            ],
            'step' => $this->step($review),
            'result' => $review->status === ReviewStatus::Evaluated ? $this->result($review) : null,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function step(Review $review): ?array
    {
        return match ($review->status) {
            ReviewStatus::AwaitingConceptAnswer => [
                'question' => $review->conceptQuestion->question,
                'answerUrl' => route('reviews.concept-answer', $review),
            ],
            ReviewStatus::AwaitingDeepDive => [
                'followUpQuestionCount' => (int) config('review.deep_dive.follow_up_questions'),
                'submitUrl' => route('reviews.deep-dive', $review),
            ],
            ReviewStatus::AwaitingFollowUp => $this->followUpStep($review),
            ReviewStatus::EvaluationFailed => [
                'error' => $review->evaluation_error,
                'evaluateAgainUrl' => route('reviews.evaluate-again', $review),
            ],
            default => null,
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function followUpStep(Review $review): array
    {
        $deepDive = $review->deepDive;
        $pending = $deepDive->followUpQuestions->firstWhere('answer', null);

        return [
            'followUpQuestionCount' => (int) config('review.deep_dive.follow_up_questions'),
            'answered' => $deepDive->followUpQuestions->whereNotNull('answer')->map(fn (FollowUpQuestion $question): array => [
                'position' => $question->position,
                'question' => $question->question,
                'answer' => $question->answer,
            ])->values()->all(),
            'pending' => $pending === null ? null : [
                'position' => $pending->position,
                'question' => $pending->question,
                'answerUrl' => route('follow-ups.answer', $pending),
            ],
            'error' => $pending === null ? $deepDive->follow_up_error : null,
            'askAgainUrl' => route('deep-dives.ask-again', $deepDive),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function result(Review $review): array
    {
        $pullRequest = $review->pullRequest;
        $answerKey = $pullRequest->answerKey();
        $foundIssueIds = $review->comments
            ->filter(fn (ReviewComment $comment): bool => $comment->result() === CommentResult::Found)
            ->pluck('matched_issue_id')
            ->all();
        $xpTransaction = $this->xpTransactions->of(XpSource::Review, $review->id);
        $levelChange = $this->levelChanges->causedBy($review);
        $deepDive = $review->deepDive;

        return [
            'finalScore' => $review->final_score,
            'passed' => $review->passed,
            'issuesFound' => $review->issues_found,
            'issuesTotal' => $review->issues_total,
            'falsePositiveCount' => $review->false_positive_count,
            'verdictCorrect' => $review->verdict_correct,
            'timeSpent' => DurationLabel::format($review->time_spent_seconds),
            'referenceTime' => DurationLabel::format($review->reference_time_seconds),
            'metrics' => [
                'detection' => $review->detection_rate,
                'explanation' => $review->explanation_score,
                'severity' => $review->severity_accuracy,
                'commentQuality' => $review->comment_quality,
                'prioritization' => $review->prioritization_score,
                'actionability' => $review->actionability_score,
                'noise' => $review->noise_ratio,
                'conceptAnswer' => $review->concept_answer_score,
                'speed' => $review->speed_ratio,
            ],
            'feedback' => $review->feedback,
            'xp' => $xpTransaction === null ? null : [
                'amount' => $xpTransaction->amount,
                'reason' => $xpTransaction->reason->label(),
                'bonus' => $xpTransaction->bonus,
                'balanceAfter' => $xpTransaction->balance_after,
            ],
            'files' => $this->filesWithIssueLines($this->pullRequests->present($pullRequest)['files'], $answerKey),
            'generalComment' => $review->general_comment,
            // Feature 13: my self-explanation, shown next to what the answer key expected.
            'selfExplanation' => $review->self_explanation === null ? null : [
                'text' => $review->self_explanation,
                'correct' => $review->self_explanation_correct,
                'feedback' => $review->self_explanation_feedback,
            ],
            // Feature 13: a mistake made while sure gets a highlight (and comes back on the next pull request).
            'confidence' => $review->confidence === null ? null : [
                'label' => $review->confidence->label(),
                'sureMistake' => $review->confidence === Confidence::Sure && $review->passed === false,
            ],
            'expectedActions' => array_map(fn (ReviewAction $action): string => $action->label(), $this->verdictJudge->correctActions($answerKey)),
            'comments' => $review->comments->map(fn (ReviewComment $comment): array => [
                'location' => $comment->file.':'.$comment->lines()->label(),
                'severity' => $comment->severity->value,
                'result' => $comment->result()?->label(),
                'severityCorrect' => $comment->severity_correct,
                'body' => $comment->body,
                'suggestedFix' => $comment->suggested_fix,
                'feedback' => $comment->feedback,
            ])->values()->all(),
            'answerKey' => [
                'issues' => array_map(fn (AnswerKeyIssue $issue): array => [
                    'location' => $issue->file.':'.$issue->lines->label(),
                    'title' => $issue->title,
                    'severity' => $issue->severity->value,
                    'found' => in_array($issue->id, $foundIssueIds, true),
                    'explanation' => $issue->explanation,
                    'fix' => $issue->fix,
                ], $answerKey->issues),
                'distractors' => array_map(fn (Distractor $distractor): array => [
                    'location' => $distractor->file.':'.$distractor->lines->label(),
                    'text' => $distractor->whyItIsCorrect,
                ], $answerKey->distractors),
                'acceptableAlternatives' => array_map(fn (AcceptableAlternative $alternative): array => [
                    'location' => $alternative->file.':'.$alternative->lines->label(),
                    'text' => $alternative->explanation,
                ], $answerKey->acceptableAlternatives),
            ],
            'models' => [
                'generatedBy' => $pullRequest->generated_by,
                'validatedBy' => $pullRequest->validated_by,
                'evaluatedBy' => $review->evaluated_by,
            ],
            'conceptQuestion' => $review->conceptQuestion === null ? null : [
                'question' => $review->conceptQuestion->question,
                'answer' => $review->conceptQuestion->answer,
                'score' => $review->conceptQuestion->score,
                'expectedAnswer' => $answerKey->conceptQuestion?->expectedAnswer,
                'feedback' => $review->conceptQuestion->feedback,
            ],
            'deepDive' => $deepDive?->depth_score === null ? null : [
                'score' => $deepDive->depth_score,
                'feedback' => $deepDive->feedback,
                'conceptsCovered' => $deepDive->concepts_covered ?? [],
                'expectedConcepts' => $answerKey->expectedDeepDiveConcepts,
                'text' => $deepDive->text,
                'followUps' => $deepDive->followUpQuestions->map(fn (FollowUpQuestion $question): array => [
                    'position' => $question->position,
                    'question' => $question->question,
                    'answer' => $question->answer,
                    'feedback' => $question->feedback,
                ])->values()->all(),
            ],
            'levelChange' => $levelChange === null ? null : [
                'from' => $levelChange->from_level->value,
                'to' => $levelChange->to_level->value,
                'url' => route('level-changes.show', $levelChange),
            ],
            'nextStep' => $this->nextStep($review),
            // Spec 5.6: only after the review, since the link gives the bug away.
            'realBug' => $this->realBug($review),
        ];
    }

    /**
     * @return array{project: string, url: string, license: string}|null
     */
    private function realBug(Review $review): ?array
    {
        $source = $review->pullRequest->real_bug_source_id === null ? null : RealBugSource::query()->find($review->pullRequest->real_bug_source_id);

        return $source === null ? null : ['project' => $source->project, 'url' => $source->url, 'license' => $source->license];
    }

    /**
     * @param  list<array{path: string, status: string, diff: string}>  $files
     * @return list<array{path: string, status: string, diff: string, issueLines: list<int>}>
     */
    private function filesWithIssueLines(array $files, AnswerKey $answerKey): array
    {
        $reviewableFiles = array_values(array_filter($files, fn (array $file): bool => $file['status'] !== 'deleted'));

        return array_map(function (array $file) use ($answerKey): array {
            $issueLines = [];

            foreach ($answerKey->issues as $issue) {
                if ($issue->file === $file['path']) {
                    array_push($issueLines, ...range($issue->lines->start, $issue->lines->end));
                }
            }

            return [...$file, 'issueLines' => array_values(array_unique($issueLines))];
        }, $reviewableFiles);
    }

    /**
     * @return array{kind: string, url: string}
     */
    private function nextStep(Review $review): array
    {
        $examAttempt = $this->exams->attemptOf($review->pull_request_id);

        if ($examAttempt !== null) {
            return ['kind' => 'exam', 'url' => route('level-exams.show', $examAttempt)];
        }

        if ($review->needs_lesson || $review->lesson !== null) {
            return ['kind' => 'lesson', 'url' => route('lessons.start', $review)];
        }

        return ['kind' => 'next', 'url' => route('training.next')];
    }
}
